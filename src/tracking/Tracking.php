<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use parallelogram\seo\support\Read;

use function array_key_exists;
use function trim;

/**
 * A site's trackers and consent defaults. With ParallelogramJS, trackers are
 * output as DeferTracker blocks it loads after the first interaction;
 * without it, as each vendor's own snippet.
 *
 * @api
 */
final readonly class Tracking
{
    /**
     * @param array<string, string> $ids Tracker ids by provider name ({@see Provider}).
     */
    public function __construct(
        public array $ids = [],
        public bool $useParallelogramJs = true,
        public Consent $consent = new Consent(),
    ) {}

    /**
     * Reads tracking from a form, an export file or a database row. Unknown
     * providers are dropped; ids are kept as typed, so the CP can show which
     * are invalid.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $ids = [];

        foreach (Read::map($data['ids'] ?? null) as $name => $id) {
            if (null === Provider::tryFrom($name) || '' === trim($id)) {
                continue;
            }

            $ids[$name] = trim($id);
        }

        return new self(
            $ids,
            Read::bool($data['useParallelogramJs'] ?? null, default: true),
            Consent::fromArray(Read::array($data['consent'] ?? null)),
        );
    }

    /**
     * Providers whose id doesn't look like one of theirs.
     *
     * @return list<Provider>
     */
    public function invalid(): array
    {
        $invalid = [];

        foreach (Provider::cases() as $provider) {
            if (
                ! array_key_exists($provider->value, $this->ids)
                || $provider->isValidId($this->ids[$provider->value])
            ) {
                continue;
            }

            $invalid[] = $provider;
        }

        return $invalid;
    }

    /**
     * Whether anything would be output: a tracker or consent defaults.
     */
    public function isEmpty(): bool
    {
        return [] === $this->trackers() && ! $this->consent->enabled;
    }

    /**
     * @return array{ids: array<string, string>, useParallelogramJs: bool, consent: array{enabled: bool, states: array<string, string>, waitForUpdate: int, regions: list<array{regions: list<string>, states: array<string, string>}>}}
     */
    public function toArray(): array
    {
        return [
            'ids'                => $this->ids,
            'useParallelogramJs' => $this->useParallelogramJs,
            'consent'            => $this->consent->toArray(),
        ];
    }

    /**
     * The trackers with valid ids, in {@see Provider} order. Invalid ids are
     * never output.
     *
     * @return list<Tracker>
     */
    public function trackers(): array
    {
        $trackers = [];

        foreach (Provider::cases() as $provider) {
            $id = $this->ids[$provider->value] ?? '';

            if (! $provider->isValidId($id)) {
                continue;
            }

            $trackers[] = new Tracker($provider, $id);
        }

        return $trackers;
    }
}
