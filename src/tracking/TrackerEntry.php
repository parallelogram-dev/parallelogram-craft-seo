<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use parallelogram\seo\support\Read;

use function array_keys;
use function trim;

/**
 * A tracker as saved: the name of its kind and the ID as typed. It's only
 * output once {@see Tracking::trackers()} finds the kind and the ID passes
 * its check.
 *
 * @api
 */
final readonly class TrackerEntry
{
    public function __construct(
        public string $type,
        public string $id,
    ) {}

    /**
     * Rows from a form, an export file or a database row (`trackers`), or
     * the IDs by kind (`ids`) saved before a site could have more than one
     * tracker of a kind. Rows without a kind or an ID are dropped; IDs are
     * kept as typed.
     *
     * @param array<array-key, mixed> $data
     *
     * @return list<self>
     */
    public static function listFrom(array $data): array
    {
        $entries = [];
        $rows    = Read::array($data['trackers'] ?? null);

        foreach (array_keys($rows) as $key) {
            $row       = Read::array($rows[$key] ?? null);
            $entries[] = new self(
                trim(Read::string($row['type'] ?? $row['provider'] ?? null)),
                trim(Read::string($row['id'] ?? null)),
            );
        }

        foreach (Read::map($data['ids'] ?? null) as $type => $id) {
            $entries[] = new self(trim($type), trim($id));
        }

        $kept = [];

        foreach ($entries as $entry) {
            if ('' === $entry->type || '' === $entry->id) {
                continue;
            }

            $kept[] = $entry;
        }

        return $kept;
    }

    /**
     * @return array{type: string, id: string}
     */
    public function toArray(): array
    {
        return ['type' => $this->type, 'id' => $this->id];
    }
}
