<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use parallelogram\seo\support\Read;

/**
 * A site's trackers and consent defaults. A site can have more than one
 * tracker of a kind, such as two GA4 properties.
 *
 * Trackers are kept as saved ({@see TrackerEntry}), including kinds no
 * longer registered, and only output when {@see trackers()} finds their kind
 * and their ID passes its check.
 *
 * @api
 */
final readonly class Tracking
{
    /**
     * @param list<TrackerEntry> $entries
     */
    public function __construct(
        public array $entries = [],
        public Consent $consent = new Consent(),
    ) {}

    /**
     * Reads tracking from a form, an export file or a database row: tracker
     * rows (`trackers`), or the IDs by kind (`ids`) saved before a site could
     * have more than one tracker of a kind. Rows without a kind or an ID are
     * dropped; IDs are kept as typed, so the CP can show which are invalid.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            TrackerEntry::listFrom($data),
            Consent::fromArray(Read::array($data['consent'] ?? null)),
        );
    }

    /**
     * Rows whose kind isn't registered or whose ID doesn't look like one of
     * its kind's.
     *
     * @return list<TrackerEntry>
     */
    public function invalid(TrackerTypes $types): array
    {
        $invalid = [];

        foreach ($this->entries as $entry) {
            if ($types->get($entry->type)?->isValidId($entry->id) ?? false) {
                continue;
            }

            $invalid[] = $entry;
        }

        return $invalid;
    }

    /**
     * @return array{trackers: list<array{type: string, id: string}>, consent: array{enabled: bool, states: array<string, string>, waitForUpdate: int, regions: list<array{regions: list<string>, states: array<string, string>}>}}
     */
    public function toArray(): array
    {
        $trackers = [];

        foreach ($this->entries as $entry) {
            $trackers[] = $entry->toArray();
        }

        return ['trackers' => $trackers, 'consent' => $this->consent->toArray()];
    }

    /**
     * The trackers whose kind is registered and whose ID passes its check,
     * in the order they were added. Invalid IDs are never output.
     *
     * @return list<Tracker>
     */
    public function trackers(TrackerTypes $types): array
    {
        $trackers = [];

        foreach ($this->entries as $entry) {
            $type = $types->get($entry->type);

            if (null === $type || ! $type->isValidId($entry->id)) {
                continue;
            }

            $trackers[] = new Tracker($type, $entry->id);
        }

        return $trackers;
    }
}
