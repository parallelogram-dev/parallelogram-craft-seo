<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\elements\db\EntryQuery;
use craft\elements\Entry;
use craft\models\EntryType;
use craft\models\Section;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\profiles\ProfileTarget;

use function array_filter;
use function array_map;
use function array_values;
use function count;

/**
 * The sitemap groups for a site's sections: one per channel or structure
 * with URLs in the site, limited to its listed entry types, and one for
 * every listed single with a URL together. An entry type's rule applies
 * unless its section's profile sets one.
 *
 * @internal
 */
final readonly class SectionSitemapGroups
{
    public const string SINGLES = 'singles';

    /**
     * @param list<Section> $sections
     */
    public function __construct(
        private array $sections,
        private ProfileSet $profiles,
    ) {}

    /**
     * The section's key, then its entry types' keys.
     *
     * @return list<ProfileKey>
     */
    private static function keys(Section $section): array
    {
        return [
            new ProfileKey(ProfileTarget::Section, (string) $section->uid),
            ...array_map(
                static fn(EntryType $type): ProfileKey => new ProfileKey(ProfileTarget::EntryType, (string) $type->uid),
                array_values($section->getEntryTypes()),
            ),
        ];
    }

    /**
     * @return list<SitemapGroup>
     */
    public function forSite(int $siteId): array
    {
        $groups = [];

        foreach ($this->sections as $section) {
            if (Section::TYPE_SINGLE === $section->type || ! SitemapGroups::hasUrls($section, $siteId)) {
                continue;
            }

            $group = $this->sectionGroup($section);

            if (null !== $group) {
                $groups[] = $group;
            }
        }

        $singles = $this->singles($siteId);

        return null === $singles ? $groups : [...$groups, $singles];
    }

    /**
     * The section's group, limited to its listed entry types; null when none
     * is listed.
     */
    private function sectionGroup(Section $section): ?SitemapGroup
    {
        $types  = array_values($section->getEntryTypes());
        $keys   = self::keys($section);
        $own    = new ProfileKey(ProfileTarget::Section, (string) $section->uid);
        $listed = array_values(array_filter(
            $types,
            fn(EntryType $type): bool => $this->profiles->sitemapRules([
                $own,
                new ProfileKey(ProfileTarget::EntryType, (string) $type->uid),
            ])->listed(),
        ));
        $id      = (int) $section->id;
        $typeIds = count($listed) === count($types)
            ? null
            : array_map(static fn(EntryType $type): int => (int) $type->id, $listed);

        return [] === $listed
            ? null
            : new SitemapGroup(
                "section-{$section->handle}",
                static fn(int $site): EntryQuery => Entry::find()->sectionId($id)->typeId($typeIds)->siteId($site),
                $keys,
            );
    }

    /**
     * Every single with a URL in the site whose profiles list it, in one
     * group; null when there are none.
     */
    private function singles(int $siteId): ?SitemapGroup
    {
        $ids  = [];
        $keys = [];

        foreach ($this->sections as $section) {
            if (Section::TYPE_SINGLE !== $section->type || ! SitemapGroups::hasUrls($section, $siteId)) {
                continue;
            }

            $sectionKeys = self::keys($section);

            foreach ($sectionKeys as $key) {
                $keys[] = $key;
            }

            if ($this->profiles->sitemapRules($sectionKeys)->listed()) {
                $ids[] = (int) $section->id;
            }
        }

        return [] === $ids
            ? null
            : new SitemapGroup(
                self::SINGLES,
                static fn(int $site): EntryQuery => Entry::find()->sectionId($ids)->siteId($site),
                $keys,
            );
    }
}
