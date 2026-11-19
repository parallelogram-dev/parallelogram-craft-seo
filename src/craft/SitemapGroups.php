<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\elements\Category;
use craft\elements\db\CategoryQuery;
use craft\models\CategoryGroup;
use craft\models\Section;
use parallelogram\seo\events\RegisterSitemapGroupsEvent;
use parallelogram\seo\Plugin;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\profiles\ProfileTarget;
use yii\base\Event;

/**
 * A site's sitemap groups: its sections' ({@see SectionSitemapGroups}),
 * then one per category group with URLs in the site whose profile doesn't
 * leave it out. Then {@see Plugin::EVENT_REGISTER_SITEMAP_GROUPS} lets
 * modules add their own, such as Commerce product types.
 *
 * @internal
 */
final readonly class SitemapGroups
{
    /**
     * @param list<CategoryGroup> $categoryGroups
     */
    public function __construct(
        private SectionSitemapGroups $sections,
        private array $categoryGroups,
        private ProfileSet $profiles,
    ) {}

    /**
     * Whether a section or category group has URLs in the site.
     */
    public static function hasUrls(Section|CategoryGroup $owner, int $siteId): bool
    {
        return $owner->getSiteSettings()[$siteId]->hasUrls ?? false;
    }

    /**
     * @return list<SitemapGroup>
     */
    public function forSite(int $siteId): array
    {
        $event = new RegisterSitemapGroupsEvent([
            'siteId' => $siteId,
            'groups' => [...$this->sections->forSite($siteId), ...$this->categoryGroupsFor($siteId)],
        ]);
        Event::trigger(Plugin::class, Plugin::EVENT_REGISTER_SITEMAP_GROUPS, $event);

        return $event->groups;
    }

    /**
     * @return list<SitemapGroup>
     */
    private function categoryGroupsFor(int $siteId): array
    {
        $groups = [];

        foreach ($this->categoryGroups as $group) {
            $key = new ProfileKey(ProfileTarget::CategoryGroup, (string) $group->uid);

            if (! self::hasUrls($group, $siteId) || ! $this->profiles->sitemapRules([$key])->listed()) {
                continue;
            }

            $id       = (int) $group->id;
            $groups[] = new SitemapGroup(
                "category-{$group->handle}",
                static fn(int $site): CategoryQuery => Category::find()->groupId($id)->siteId($site),
                [$key],
            );
        }

        return $groups;
    }
}
