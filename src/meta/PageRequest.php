<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * The request a page is rendered for.
 *
 * @api
 */
final readonly class PageRequest
{
    /**
     * @param string $url The page's absolute URL; any query string is ignored.
     * @param array<array-key, mixed> $query The request's query parameters.
     */
    public function __construct(
        public string $url,
        public array $query = [],
        public int $pageNum = 1,
    ) {}
}
