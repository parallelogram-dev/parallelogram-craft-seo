<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use parallelogram\seo\support\Read;

use function array_key_exists;
use function array_merge;
use function in_array;

/**
 * A site's consent defaults, in Google Consent Mode v2's terms. They govern
 * every tracker, not only Google's: Google's tags get them as
 * `gtag('consent', 'default', …)` before any tag, other vendors use their own
 * consent controls or are held back ({@see ConsentGate}), and a consent
 * banner updates them by dispatching `p-seo:consent` on `window`.
 *
 * @api
 */
final readonly class Consent
{
    public const string DENIED = 'denied';

    public const string GRANTED = 'granted';

    /**
     * Every consent type, with the default most banners start from: nothing
     * granted except what the site needs to work and stay secure.
     */
    public const array DEFAULT_STATES = [
        'ad_storage'              => self::DENIED,
        'ad_user_data'            => self::DENIED,
        'ad_personalization'      => self::DENIED,
        'analytics_storage'       => self::DENIED,
        'functionality_storage'   => self::GRANTED,
        'personalization_storage' => self::DENIED,
        'security_storage'        => self::GRANTED,
    ];

    public const int DEFAULT_WAIT = 500;

    /**
     * @param array<string, string> $states `granted` or `denied` by consent type.
     * @param int $waitForUpdate Milliseconds tags wait for a banner's update before using the defaults.
     * @param list<RegionConsent> $regions Defaults for particular regions.
     */
    public function __construct(
        public bool $enabled = false,
        public array $states = self::DEFAULT_STATES,
        public int $waitForUpdate = self::DEFAULT_WAIT,
        public array $regions = [],
    ) {}

    /**
     * Reads consent from a form, an export file or a database row. A preset
     * other than Custom (`preset`, from the CP) sets every state; otherwise
     * the given states are kept, with the defaults for any missing.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $wait   = Read::int($data['waitForUpdate'] ?? null) ?? self::DEFAULT_WAIT;
        $preset = Read::string($data['preset'] ?? null, default: ConsentPresets::CUSTOM);

        return new self(
            Read::bool($data['enabled'] ?? null, default: false),
            ConsentPresets::CUSTOM === $preset
                ? self::states(Read::map($data['states'] ?? null)) + self::DEFAULT_STATES
                : ConsentPresets::states($preset),
            $wait < 0 ? 0 : $wait,
            RegionConsent::listFrom($data['regions'] ?? null),
        );
    }

    /**
     * Keeps only known consent types with a state of `granted` or `denied`.
     *
     * @param array<string, string> $states
     *
     * @return array<string, string>
     */
    public static function states(array $states): array
    {
        $known = [];

        foreach ($states as $type => $state) {
            if (! self::isKnown($type, $state)) {
                continue;
            }

            $known[$type] = $state;
        }

        return $known;
    }

    private static function isKnown(string $type, string $state): bool
    {
        return (
            array_key_exists($type, self::DEFAULT_STATES)
                && in_array($state, [self::GRANTED, self::DENIED], strict: true)
        );
    }

    /**
     * The preset the states match ({@see ConsentPresets}), or Custom.
     */
    public function preset(): string
    {
        return ConsentPresets::presetFor($this->states);
    }

    /**
     * The region defaults as the CP's rows: one country and a preset each.
     *
     * @return list<array{region: string, preset: string}>
     */
    public function regionRows(): array
    {
        $rows = [];

        foreach ($this->regions as $region) {
            $rows[] = $region->toRows();
        }

        return array_merge(...$rows);
    }

    /**
     * @return array{enabled: bool, states: array<string, string>, waitForUpdate: int, regions: list<array{regions: list<string>, states: array<string, string>}>}
     */
    public function toArray(): array
    {
        $regions = [];

        foreach ($this->regions as $region) {
            $regions[] = $region->toArray();
        }

        return [
            'enabled'       => $this->enabled,
            'states'        => $this->states,
            'waitForUpdate' => $this->waitForUpdate,
            'regions'       => $regions,
        ];
    }
}
