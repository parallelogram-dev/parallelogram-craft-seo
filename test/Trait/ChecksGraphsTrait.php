<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Trait;

use function array_column;
use function array_count_values;
use function array_filter;
use function array_keys;
use function array_values;
use function count;
use function in_array;
use function is_array;
use function is_string;

/**
 * Checks a JSON-LD graph holds together: every node has a type, `@id`s are
 * unique, and every reference (an object with only an `@id`) names a node in
 * the graph.
 *
 * @internal
 */
trait ChecksGraphsTrait
{
    /**
     * Problems with the graph, empty when there are none.
     *
     * @param list<array<array-key, mixed>> $graph
     *
     * @return list<string>
     */
    protected static function graphProblems(array $graph): array
    {
        $ids        = array_values(array_filter(array_column($graph, column_key: '@id'), is_string(...)));
        $references = [];
        $problems   = [];

        self::collectReferences($graph, $references);

        $types = array_filter(array_column($graph, column_key: '@type'), is_string(...));

        if (count($types) !== count($graph)) {
            $problems[] = 'A node has no @type.';
        }

        if ([] !== array_filter(array_count_values($ids), static fn(int $count): bool => $count > 1)) {
            $problems[] = 'Two nodes share an @id.';
        }

        foreach ($references as $reference) {
            if (in_array($reference, $ids, strict: true)) {
                continue;
            }

            $problems[] = "Nothing in the graph is {$reference}.";
        }

        return $problems;
    }

    /**
     * @param array<array-key, mixed> $value
     * @param list<string> $references
     */
    private static function collectReferences(array $value, array &$references): void
    {
        if (['@id'] === array_keys($value) && is_string($value['@id'] ?? null)) {
            $references[] = $value['@id'];

            return;
        }

        foreach (array_keys($value) as $key) {
            if (! is_array($value[$key] ?? null)) {
                continue;
            }

            self::collectReferences($value[$key], $references);
        }
    }
}
