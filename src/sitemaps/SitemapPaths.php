<?php

declare(strict_types=1);

namespace parallelogram\seo\sitemaps;

use function ceil;
use function max;

/**
 * Where a site's sitemaps live, relative to the site's base URL, and how
 * their pages are counted.
 *
 * The index is `sitemap.xml`. Each group of pages is split into sitemaps of
 * up to {@see PAGE_SIZE} URLs: `sitemaps/{group}-{page}.xml`, e.g.
 * `sitemaps/section-news-1.xml`, `sitemaps/category-topics-2.xml` or
 * `sitemaps/singles-1.xml`. Group IDs are lowercase letters, optionally
 * followed by a hyphen and a Craft handle.
 *
 * @api
 */
final class SitemapPaths
{
    public const string GROUP_PATTERN = '[a-z]+(?:-[A-Za-z0-9_]+)?';

    public const string INDEX = 'sitemap.xml';

    public const int PAGE_SIZE = 1000;

    /**
     * How many sitemaps a group of this many pages needs.
     */
    public static function count(int $total): int
    {
        return (int) ceil(max(0, $total) / self::PAGE_SIZE);
    }

    /**
     * How many URLs come before the given sitemap (numbered from 1).
     */
    public static function offset(int $page): int
    {
        return (max(1, $page) - 1) * self::PAGE_SIZE;
    }

    public static function page(string $group, int $page): string
    {
        return "sitemaps/{$group}-{$page}.xml";
    }

    /**
     * The URL rule that matches a group's sitemap, for Craft's URL manager.
     */
    public static function rule(): string
    {
        return 'sitemaps/<group:' . self::GROUP_PATTERN . '>-<page:\d+>.xml';
    }
}
