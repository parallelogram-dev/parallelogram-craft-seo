<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Closure;
use craft\elements\db\ElementQueryInterface;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\sitemaps\SitemapPaths;

/**
 * A group of pages listed in its own sitemaps: a section, a category group,
 * every single, or anything a module registers. The query finds the group's
 * elements in a site; the sitemap narrows it to live pages with URLs that
 * aren't opted out.
 *
 * The profile keys are the ones whose profiles can change the group's
 * sitemap rules, so editing those profiles purges its sitemaps.
 *
 * @api
 */
final readonly class SitemapGroup
{
    /**
     * @param string $id Lowercase letters, optionally followed by a hyphen and a handle ({@see SitemapPaths::GROUP_PATTERN}).
     * @param Closure(int): ElementQueryInterface $query Finds the group's elements in the given site.
     * @param list<ProfileKey> $keys
     */
    public function __construct(
        public string $id,
        private Closure $query,
        public array $keys = [],
    ) {}

    public function query(int $siteId): ElementQueryInterface
    {
        return ($this->query)($siteId);
    }
}
