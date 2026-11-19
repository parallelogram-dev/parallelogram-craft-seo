<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use function array_filter;
use function array_replace;
use function is_string;

/**
 * Adds the nodes a template gave `seo.schema(...)` to a page's graph.
 *
 * A node whose `@id` matches a node already in the graph is merged into it:
 * its keys replace that node's, and a key set to null removes it, e.g.
 * `seo.schema({ '@id': entry.url ~ '#primary', '@type': 'Place' })`.
 * Any other node is added to the end of the graph as it is.
 *
 * @api
 */
final class GraphMerger
{
    /**
     * @param list<array<array-key, mixed>> $graph
     * @param list<array<array-key, mixed>> $nodes
     *
     * @return list<array<array-key, mixed>>
     */
    public static function merge(array $graph, array $nodes): array
    {
        foreach ($nodes as $node) {
            $index = self::find($graph, $node['@id'] ?? null);

            if (null === $index) {
                $graph[] = $node;

                continue;
            }

            $graph[$index] = array_filter(
                array_replace($graph[$index] ?? [], $node),
                static fn(mixed $value): bool => null !== $value,
            );
        }

        return $graph;
    }

    /**
     * @param list<array<array-key, mixed>> $graph
     *
     * @return int<0, max>|null
     */
    private static function find(array $graph, mixed $id): ?int
    {
        if (! is_string($id) || '' === $id) {
            return null;
        }

        foreach ($graph as $index => $node) {
            if ($id === ($node['@id'] ?? null)) {
                return $index;
            }
        }

        return null;
    }
}
