<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;

use function array_map;
use function in_array;

/**
 * What the New profile modal offers: every target that has no profile yet,
 * named plainly and grouped by kind ("Sections", "Entry types"…).
 *
 * @internal
 */
final class AvailableTargets
{
    /**
     * @param list<ProfileKey> $taken
     *
     * @return list<array{label: string, value: string, group: string}>
     */
    public static function of(ProfileTargets $targets, array $taken): array
    {
        $used = array_map(ProfileTargets::value(...), $taken);
        $free = [];

        foreach ($targets->options() as $option) {
            if (in_array($option['value'], $used, strict: true)) {
                continue;
            }

            $key    = ProfileTargets::key($option['value']);
            $free[] = [
                'label' => null === $key ? $option['label'] : $targets->plainName($key),
                'value' => $option['value'],
                'group' => null === $key ? '' : self::plural($key->target),
            ];
        }

        return $free;
    }

    private static function plural(ProfileTarget $target): string
    {
        return match ($target) {
            ProfileTarget::CategoryGroup => 'Category groups',
            ProfileTarget::EntryType     => 'Entry types',
            ProfileTarget::ProductType   => 'Product types',
            ProfileTarget::Section       => 'Sections',
        };
    }
}
