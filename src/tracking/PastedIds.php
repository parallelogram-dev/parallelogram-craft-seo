<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * Tidies tracker IDs an editor pasted: where a whole vendor snippet went in
 * instead of the ID, the ID found in it takes its place, and a note says what
 * was kept. The CP's script does the same as the editor types
 * (`trackers.js`), so this catches what got past it.
 *
 * @api
 */
final class PastedIds
{
    /**
     * @return array{Tracking, list<string>} The tidied tracking, and a note for each ID that was taken from a snippet.
     */
    public static function extract(Tracking $tracking, TrackerTypes $types): array
    {
        $entries = [];
        $notes   = [];

        foreach ($tracking->entries as $entry) {
            $type = $types->get($entry->type);
            $id   = $type?->extractId($entry->id);

            if (null === $type || null === $id || $id === $entry->id) {
                $entries[] = $entry;

                continue;
            }

            $entries[] = new TrackerEntry($entry->type, $id);
            $notes[]   = "Kept {$id} from the {$type->info->label} snippet you pasted.";
        }

        return [new Tracking($entries, $tracking->consent), $notes];
    }
}
