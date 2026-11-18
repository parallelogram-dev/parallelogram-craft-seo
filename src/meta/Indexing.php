<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Whether search engines may index a page and follow its links, and whether
 * it is listed in the sitemap.
 *
 * @api
 */
final readonly class Indexing
{
    public function __construct(
        public bool $noindex = false,
        public bool $nofollow = false,
        public bool $excludeFromSitemap = false,
    ) {}
}
