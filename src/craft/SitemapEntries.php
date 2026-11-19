<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\elements\db\ElementQueryInterface;
use craft\models\Site;
use DateTimeImmutable;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\sitemaps\SitemapPaths;
use parallelogram\seo\sitemaps\SitemapUrl;
use yii\base\InvalidConfigException;

use function assert;

use const SORT_ASC;
use const SORT_DESC;

/**
 * Finds the pages a sitemap group lists in a site: live elements with URLs
 * that no editor has opted out ({@see SitemapExclusions}), in ID order so
 * sitemaps page stably. Each page carries its other language versions
 * ({@see SitemapAlternates}), its image ({@see SitemapImages}) and the
 * sitemap rules its profiles set.
 *
 * @internal
 */
final readonly class SitemapEntries
{
    /**
     * @param array<array-key, mixed>|null $exclusion The opt-out condition, or null when nothing can be opted out.
     * @param list<Site> $sites Every site.
     */
    public function __construct(
        private ?array $exclusion,
        private ProfileSet $profiles,
        private SitemapAlternates $alternates,
        private SitemapImages $images,
        private array $sites,
    ) {}

    private static function date(ElementInterface $element): DateTimeImmutable
    {
        $date = $element->dateUpdated;
        assert(null !== $date, description: 'Saved elements always have an update date.');

        return DateTimeImmutable::createFromInterface($date);
    }

    /**
     * When the group's most recently changed page changed.
     */
    public function lastModified(SitemapGroup $group, int $siteId): ?DateTimeImmutable
    {
        $newest =
            QueriedElements::all(
                $this->query($group, $siteId)->orderBy(['elements.dateUpdated' => SORT_DESC])->limit(1),
            )[0] ?? null;

        return null === $newest ? null : self::date($newest);
    }

    /**
     * One sitemap's pages (numbered from 1).
     *
     * @return list<SitemapUrl>
     *
     * @throws InvalidConfigException When an element's profile keys can't be read.
     */
    public function page(SitemapGroup $group, Site $site, int $page): array
    {
        $elements = QueriedElements::all(
            $this->query($group, (int) $site->id)
                ->offset(SitemapPaths::offset($page))
                ->limit(SitemapPaths::PAGE_SIZE),
        );
        $alternates = $this->alternates->of($group, $elements);
        $urls       = [];

        foreach ($elements as $element) {
            $urls[] = new SitemapUrl(
                (string) $element->getUrl(),
                self::date($element),
                $alternates[(int) $element->id] ?? [],
                $this->images->of($element),
                $this->profiles->sitemapRules(ProfileKeys::for($element)),
            );
        }

        return $urls;
    }

    public function site(int $siteId): ?Site
    {
        foreach ($this->sites as $site) {
            if ($siteId === $site->id) {
                return $site;
            }
        }

        return null;
    }

    public function total(SitemapGroup $group, int $siteId): int
    {
        return (int) $this->query($group, $siteId)->count();
    }

    private function query(SitemapGroup $group, int $siteId): ElementQueryInterface
    {
        $query = $group->query($siteId)->uri(':notempty:')->orderBy(['elements.id' => SORT_ASC]);

        return null === $this->exclusion ? $query : $query->andWhere($this->exclusion);
    }
}
