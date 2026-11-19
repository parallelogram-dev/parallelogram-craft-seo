<?php

declare(strict_types=1);

namespace parallelogram\seo\sitemaps;

use DateTimeImmutable;
use parallelogram\seo\meta\Alternate;
use parallelogram\seo\profiles\SitemapRules;

/**
 * One page in a sitemap: its URL, when it last changed, its other language
 * versions, its images, and its priority and change frequency.
 *
 * @api
 */
final readonly class SitemapUrl
{
    /**
     * @param list<Alternate> $alternates
     * @param list<string> $images Image URLs.
     */
    public function __construct(
        public string $url,
        public ?DateTimeImmutable $lastModified = null,
        public array $alternates = [],
        public array $images = [],
        public SitemapRules $rules = new SitemapRules(),
    ) {}
}
