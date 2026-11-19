<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\helpers\UrlHelper;
use craft\models\Site;
use Generator;
use Override;
use parallelogram\craftkit\cache\Tag;
use parallelogram\craftkit\cache\TagCollectorInterface;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\craftkit\urls\SiteUrl;
use parallelogram\craftkit\urls\UrlProviderInterface;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\sitemaps\SitemapLink;
use parallelogram\seo\sitemaps\SitemapPaths;
use parallelogram\seo\sitemaps\SitemapUrl;
use yii\base\Exception;
use yii\base\InvalidConfigException;

use function array_map;

/**
 * A site's sitemap index and sitemaps, built on request and held in the data
 * cache with the tags they depend on: Craft's tags for the queries that
 * found the pages (so saving an entry purges its section's sitemaps), the
 * site's tag, and the profile keys of each group.
 *
 * Cache keys include project config's modification time, so a deploy that
 * adds a section or changes a field layout starts afresh.
 *
 * It's also the craft-kit URL provider for the site's public URLs, which
 * Parallelogram Cache warms, using the same queries.
 *
 * @api
 */
final readonly class SitemapService implements UrlProviderInterface
{
    public function __construct(
        private SitemapGroups $groups,
        private SitemapEntries $entries,
        private TaggedCache $cache,
        private TagCollectorInterface $collector,
        private string $version,
    ) {}

    /**
     * The URL of a site's sitemap index, for robots.txt.
     *
     * @throws Exception When the site's URL can't be made.
     */
    public static function indexUrl(int $siteId): string
    {
        return UrlHelper::siteUrl(SitemapPaths::INDEX, siteId: $siteId);
    }

    /**
     * Every sitemap in the site, one per 1,000 pages of each group.
     *
     * @return list<SitemapLink>
     *
     * @throws InvalidConfigException When the site's base URL can't be read.
     */
    public function index(Site $site): array
    {
        $siteId = (int) $site->id;

        return $this->cache->remember(
            "sitemap-index:{$this->version}:{$siteId}:" . UrlScope::key($siteId),
            /**
             * @throws Exception
             */
            function () use ($siteId): array {
                $links = [];

                foreach ($this->groups->forSite($siteId) as $group) {
                    $this->tag($group, $siteId);
                    $pages = SitemapPaths::count($this->entries->total($group, $siteId));

                    if (0 === $pages) {
                        continue;
                    }

                    $lastModified = $this->entries->lastModified($group, $siteId);

                    for ($page = 1; $page <= $pages; ++$page) {
                        $links[] = new SitemapLink(
                            UrlHelper::siteUrl(SitemapPaths::page($group->id, $page), siteId: $siteId),
                            $lastModified,
                        );
                    }
                }

                return $links;
            },
        );
    }

    /**
     * One sitemap's pages (numbered from 1). Empty when the site has no such
     * group or sitemap.
     *
     * @return list<SitemapUrl>
     *
     * @throws InvalidConfigException When an element's profile keys can't be read.
     */
    public function page(Site $site, string $groupId, int $page): array
    {
        $siteId = (int) $site->id;

        return $this->cache->remember(
            "sitemap:{$this->version}:{$siteId}:{$groupId}:{$page}:" . UrlScope::key($siteId),
            /**
             * @throws InvalidConfigException
             */
            function () use ($site, $siteId, $groupId, $page): array {
                foreach ($this->groups->forSite($siteId) as $group) {
                    if ($groupId !== $group->id) {
                        continue;
                    }

                    $this->tag($group, $siteId);

                    return $page < 1 ? [] : $this->entries->page($group, $site, $page);
                }

                return [];
            },
        );
    }

    /**
     * Every page in the site's sitemaps.
     *
     * @return Generator<int, SiteUrl>
     *
     * @throws InvalidConfigException
     */
    #[Override]
    public function urls(int $siteId): Generator
    {
        $site = $this->entries->site($siteId);

        if (null === $site) {
            return;
        }

        foreach ($this->groups->forSite($siteId) as $group) {
            $page = 1;

            do {
                $urls = $this->page($site, $group->id, $page);

                foreach ($urls as $url) {
                    yield new SiteUrl($url->url, $url->lastModified);
                }

                ++$page;
            } while ([] !== $urls);
        }
    }

    private function tag(SitemapGroup $group, int $siteId): void
    {
        $this->collector->collect([
            Tag::site($siteId),
            ...array_map(static fn(ProfileKey $key): string => $key->tag(), $group->keys),
        ]);
    }
}
