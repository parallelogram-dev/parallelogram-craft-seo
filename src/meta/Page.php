<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Everything `{{ seo() }}` outputs for a page: its meta tags and its JSON-LD
 * graph.
 *
 * @api
 */
final readonly class Page
{
    /**
     * @param list<array<array-key, mixed>> $graph
     */
    public function __construct(
        public Meta $meta,
        public array $graph = [],
    ) {}
}
