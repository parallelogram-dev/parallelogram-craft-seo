<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use function array_keys;
use function array_map;
use function array_search;
use function array_values;
use function explode;
use function implode;
use function lcfirst;
use function preg_replace;
use function strtoupper;
use function usort;

/**
 * schema.org's types as the profile editor's type picker lists them: each
 * with a plain label ("About page" for AboutPage), its schema.org name as
 * secondary text, a one-line description and its family, grouped in the
 * order of {@see SchemaVocabulary::FAMILIES} and sorted by label.
 *
 * @api
 */
final class SchemaTypeOptions
{
    /**
     * Every type as a picker option, grouped by family and sorted by label.
     *
     * @return list<array{value: string, label: string, secondary: string, description: string, group: string}>
     */
    public static function of(SchemaVocabulary $vocabulary): array
    {
        $options = [];

        foreach ($vocabulary->types as $name => $type) {
            $options[] = [
                'value'       => $name,
                'label'       => self::plain($type['label']),
                'secondary'   => $name,
                'description' => $type['comment'],
                'group'       => $vocabulary->family($name),
            ];
        }

        usort($options, self::compare(...));

        return $options;
    }

    /**
     * A schema.org name in plain words: AboutPage becomes "About page" and
     * 3DModel "3D model", keeping acronyms such as "3D" or "TV" in capitals.
     */
    public static function plain(string $name): string
    {
        $spaced = (string) preg_replace(
            pattern: '/(?<=[a-z])(?=[A-Z])|(?<=[0-9A-Z])(?=[A-Z][a-z])/',
            replacement: ' ',
            subject: $name,
        );
        $words = explode(' ', $spaced);

        return implode(' ', array_map(
            static fn(string $word, int $index): string => 0 === $index || strtoupper($word) === $word
                ? $word
                : lcfirst($word),
            $words,
            array_keys($words),
        ));
    }

    /**
     * Orders options by family (in the order of FAMILIES, then Other), then
     * by label.
     *
     * @param array{value: string, label: string, secondary: string, description: string, group: string} $a
     * @param array{value: string, label: string, secondary: string, description: string, group: string} $b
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
