<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\models\Site;
use parallelogram\seo\meta\Alternate;
use parallelogram\seo\meta\Alternates;
use parallelogram\seo\meta\SiteVersion;

use function array_map;

/**
 * The hreflang links of a sitemap's pages, found with one query per site
 * rather than one per page, using the group's own query so the sitemap's
 * cache tags stay those of the group. The `x-default` rule is the meta's.
 *
 * @internal
 */
final readonly class SitemapAlternates
{
    /**
     * @param list<Site> $sites Every site.
     */
    public function __construct(
        private array $sites,
        private bool $xDefault,
    ) {}

    /**
     * @param list<ElementInterface> $elements
     *
     * @return array<int, list<Alternate>> Links by element ID.
     */
    public function of(SitemapGroup $group, array $elements): array
    {
        $ids   = array_map(static fn(ElementInterface $element): int => (int) $element->id, $elements);
        $urls  = $this->urls($group, $ids);
        $links = [];

        foreach ($ids as $id) {
            $versions = array_map(
                static fn(Site $site): SiteVersion => new SiteVersion(
                    $site->language,
                    $urls[(int) $site->id][$id] ?? null,
                    $site->primary,
                ),
                $this->sites,
            );

            $links[$id] = $this->xDefault ? Alternates::withDefault($versions) : Alternates::withoutDefault($versions);
        }

        return $links;
    }

    /**
     * Each element's URL in each site where it's live, by site and element.
     *
     * @param list<int> $ids
     *
     * @return array<int, array<int, string|null>>
     */
    private function urls(SitemapGroup $group, array $ids): array
    {
        $urls = [];

        foreach ($this->sites as $site) {
            $siteId = (int) $site->id;

            foreach (QueriedElements::all($group->query($siteId)->id($ids)->uri(':notempty:')) as $version) {
                $urls[$siteId][(int) $version->id] = $version->getUrl();
            }
        }

        return $urls;
    }
}
