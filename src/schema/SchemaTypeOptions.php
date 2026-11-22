<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use function array_search;
use function array_values;
use function usort;

/**
 * schema.org's types as the profile editor's type picker lists them: each
 * with its label, a one-line description and its family, grouped in the
 * order of {@see SchemaVocabulary::FAMILIES} and sorted by label.
 *
 * @api
 */
final class SchemaTypeOptions
{
    /**
     * Every type as a picker option, grouped by family and sorted by label.
     *
     * @return list<array{value: string, label: string, description: string, group: string}>
     */
    public static function of(SchemaVocabulary $vocabulary): array
    {
        $options = [];

        foreach ($vocabulary->types as $name => $type) {
            $options[] = [
                'value'       => $name,
                'label'       => $type['label'],
                'description' => $type['comment'],
                'group'       => $vocabulary->family($name),
            ];
        }

        usort($options, self::compare(...));

        return $options;
    }

    /**
     * Orders options by family (in the order of FAMILIES, then Other), then
     * by label.
     *
     * @param array{value: string, label: string, description: string, group: string} $a
     * @param array{value: string, label: string, description: string, group: string} $b
     */
    private static function compare(array $a, array $b): int
    {
        $order = [...array_values(SchemaVocabulary::FAMILIES), 'Other'];

        return (
            [array_search($a['group'], $order, strict: true), $a['label']]
                <=> [array_search($b['group'], $order, strict: true), $b['label']]
        );
    }
}
