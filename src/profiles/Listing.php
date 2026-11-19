<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\seo\support\Read;

use function trim;

/**
 * Where a profile's pages are listed: the page that indexes them (the
 * breadcrumb step between the home page and the page), and the sitemap
 * rules.
 *
 * The index page is an entry's UID, or a URI relative to the site
 * (`projects`). Empty means none.
 *
 * @api
 */
final readonly class Listing
{
    public function __construct(
        public string $indexPage = '',
        public SitemapRules $sitemap = new SitemapRules(),
    ) {}

    /**
     * @param array<array-key, mixed> $config The profile's project config entry.
     */
    public static function fromConfig(array $config): self
    {
        return new self(
            trim(Read::string($config['indexPage'] ?? null), characters: " \t\n\r\0\x0B/"),
            SitemapRules::fromConfig($config['sitemap'] ?? null),
        );
    }
}
