<?php

declare(strict_types=1);

namespace parallelogram\seo\sitemaps;

use DateTimeImmutable;

/**
 * One sitemap in a sitemap index, with when its newest page last changed.
 *
 * @api
 */
final readonly class SitemapLink
{
    public function __construct(
        public string $url,
        public ?DateTimeImmutable $lastModified = null,
    ) {}
}
