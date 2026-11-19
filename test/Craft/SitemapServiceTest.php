<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\db\Table;
use craft\elements\Asset;
use craft\elements\Entry;
use craft\events\DefineAssetUrlEvent;
use craft\helpers\UrlHelper;
use craft\models\CategoryGroup;
use craft\models\CategoryGroup_SiteSettings;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\Section;
use craft\models\Site;
use DateTimeImmutable;
use Override;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\craftkit\craft\CraftTagCollector;
use parallelogram\craftkit\craft\YiiTaggedStore;
use parallelogram\craftkit\urls\SiteUrl;
use parallelogram\seo\craft\FieldOverrides;
use parallelogram\seo\craft\LazyUrlProvider;
use parallelogram\seo\craft\QueriedElements;
use parallelogram\seo\craft\SectionSitemapGroups;
use parallelogram\seo\craft\SitemapAlternates;
use parallelogram\seo\craft\SitemapEntries;
use parallelogram\seo\craft\SitemapExclusions;
use parallelogram\seo\craft\SitemapGroup;
use parallelogram\seo\craft\SitemapGroups;
use parallelogram\seo\craft\SitemapImages;
use parallelogram\seo\craft\SitemapService;
use parallelogram\seo\events\RegisterSitemapGroupsEvent;
use parallelogram\seo\meta\Alternate;
use parallelogram\seo\Plugin;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\ChangeFrequency;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\sitemaps\SitemapLink;
use parallelogram\seo\sitemaps\SitemapUrl;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\Trait\MovesRequestHostTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\test\Trait\UsesSeoFieldTrait;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;
use yii\base\Exception;

use function array_map;
use function count;
use function implode;
use function is_callable;
use function iterator_to_array;
use function serialize;
use function str_contains;
use function uniqid;

/**
 * Sitemaps built from the sandbox's Pages section. The sandbox's sections
 * have no URLs and it has one site, so the tests give copies of its section
 * URLs (and other types), give entries URIs directly in the database, and
 * add a second "site" that is the same site in French.
 *
 * @internal
 */
#[CoversClass(SitemapService::class)]
#[CoversClass(SitemapEntries::class)]
#[CoversClass(SitemapGroups::class)]
#[CoversClass(SectionSitemapGroups::class)]
#[CoversClass(SitemapGroup::class)]
#[CoversClass(SitemapAlternates::class)]
#[CoversClass(SitemapImages::class)]
#[CoversClass(SitemapExclusions::class)]
#[CoversClass(QueriedElements::class)]
#[CoversClass(RegisterSitemapGroupsEvent::class)]
#[CoversClass(LazyUrlProvider::class)]
#[Group('integration')]
#[Group('craft')]
final class SitemapServiceTest extends TestCase
{
    use MovesRequestHostTrait;
    use UsesCraftAppTrait;
    use UsesSeoFieldTrait;

    /**
     * Gives every asset a CDN URL, as a CDN plugin would.
     *
     * @throws Throwable
     */
    public static function cdnUrl(DefineAssetUrlEvent $event): void
    {
        $asset = $event->sender;

        if ($asset instanceof Asset) {
            $event->url = "https://cdn.example.test/{$asset->filename}";
        }
    }

    /**
     * Adds a module's own group: every page in the Pages section.
     *
     * @throws Throwable
     */
    public static function registerGroup(RegisterSitemapGroupsEvent $event): void
    {
        $sectionId       = (int) self::pagesSection()->id;
        $event->groups[] = new SitemapGroup(
            'custom-all',
            static fn(int $siteId): mixed => Entry::find()->sectionId($sectionId)->siteId($siteId),
        );
    }

    /**
     * @param list<SitemapUrl> $urls
     *
     * @throws Throwable
     */
    private static function first(array $urls): SitemapUrl
    {
        return $urls[0] ?? Assert::fail('The sitemap is empty.');
    }

    /**
     * @throws Throwable
     */
    private static function french(): Site
    {
        $french           = clone self::site();
        $french->language = 'fr-FR';
        $french->primary  = false;

        return $french;
    }

    /**
     * @param list<SitemapUrl> $urls
     *
     * @return list<string>
     *
     * @throws Throwable
     */
    private static function locations(array $urls): array
    {
        return array_map(static fn(SitemapUrl $url): string => $url->url, $urls);
    }

    /**
     * A copy of the Pages section of the given type, with or without URLs in
     * every site, and with any extra entry types.
     *
     * @param Section::TYPE_* $type
     * @param list<EntryType> $extraTypes
     *
     * @throws Throwable
     */
    private static function pages(
        string $type = Section::TYPE_CHANNEL,
        bool $urls = true,
        array $extraTypes = [],
    ): Section {
        $section       = clone self::pagesSection();
        $section->type = $type;
        $settings      = [];

        foreach ($section->getSiteSettings() as $siteId => $siteSettings) {
            $copy              = clone $siteSettings;
            $copy->hasUrls     = $urls;
            $settings[$siteId] = $copy;
        }

        $section->setSiteSettings($settings);
        $section->setEntryTypes([...$section->getEntryTypes(), ...$extraTypes]);

        return $section;
    }

    /**
     * @throws Throwable
     */
    private static function pagesSection(): Section
    {
        return (
            Craft::$app->getEntries()->getSectionByHandle('pages') ?? Assert::fail('The sandbox has no Pages section.')
        );
    }

    /**
     * @throws Throwable
     */
    private static function sectionKey(): ProfileKey
    {
        return new ProfileKey(ProfileTarget::Section, (string) self::pagesSection()->uid);
    }

    /**
     * @throws Throwable
     */
    private static function site(): Site
    {
        return Craft::$app->getSites()->getPrimarySite();
    }

    /**
     * @throws Throwable
     */
    private static function typeKey(): ProfileKey
    {
        return new ProfileKey(ProfileTarget::EntryType, (string) self::pageType()->uid);
    }

    /**
     * @throws Throwable
     */
    private static function url(string $uri): string
    {
        return UrlHelper::siteUrl($uri, siteId: (int) self::site()->id);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsEachPagesOtherLanguageVersions(): void
    {
        $this->page('Church House', uri: 'pages/church-house');
        $url   = self::url('pages/church-house');
        $sites = [self::site(), self::french()];

        static::assertEquals(
            [
                [
                    Alternate::forLanguage(self::site()->language, $url),
                    Alternate::forLanguage('fr-FR', $url),
                    new Alternate(Alternate::X_DEFAULT, $url),
                ],
                [Alternate::forLanguage(self::site()->language, $url), Alternate::forLanguage('fr-FR', $url)],
            ],
            [
                self::first($this->service(
                    [self::pages()],
                    alternates: new SitemapAlternates($sites, xDefault: true),
                )->page(
                    self::site(),
                    groupId: 'section-pages',
                    page: 1,
                ))->alternates,
                self::first($this->service(
                    [self::pages()],
                    alternates: new SitemapAlternates($sites, xDefault: false),
                )->page(
                    self::site(),
                    groupId: 'section-pages',
                    page: 1,
                ))->alternates,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsModulesGroups(): void
    {
        Event::on(Plugin::class, Plugin::EVENT_REGISTER_SITEMAP_GROUPS, [self::class, 'registerGroup']);
        $this->page('Church House', uri: 'pages/church-house');

        static::assertSame(
            [self::url('sitemaps/custom-all-1.xml')],
            array_map(static fn(SitemapLink $link): string => $link->url, $this->service([])->index(self::site())),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsThePagesImageButNotTheSiteDefault(): void
    {
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);
        $image   = $this->makeImage(filename: 'hero.jpg');
        $profile = new ProfileSet([new Profile(
            'type',
            self::typeKey(),
            new Chains(image: Chain::from('gallery[0] → default')),
        )]);
        $this->page('With an image', uri: 'pages/with-image', fields: ['gallery' => [(int) $image->id]]);
        $this->page('Without', uri: 'pages/without');

        static::assertSame(
            ["https://cdn.example.test/{$image->filename}", ''],
            array_map(
                static fn(SitemapUrl $url): string => implode(' ', $url->images),
                $this->service([self::pages()], profiles: $profile)->page(
                    self::site(),
                    groupId: 'section-pages',
                    page: 1,
                ),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsTheSeoFieldsImageFirst(): void
    {
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);
        $this->addSeoField();
        $image = $this->makeImage(filename: 'share.jpg');
        $text  = $this->makeTextFile();
        $this->page('Shared', uri: 'pages/shared', fields: ['seo' => ['image' => (int) $image->id]]);
        $this->page('Not an image', uri: 'pages/text', fields: ['seo' => ['image' => (int) $text->id]]);

        static::assertSame(
            ["https://cdn.example.test/{$image->filename}", ''],
            array_map(
                static fn(SitemapUrl $url): string => implode(' ', $url->images),
                $this->service([self::pages()])->page(self::site(), groupId: 'section-pages', page: 1),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    /**
     * @throws Throwable
     */
    #[Test]
    public function datesAGroupWithoutPagesNever(): void
    {
        static::assertNull($this->entries()->lastModified(
            new SitemapGroup('custom-none', static fn(int $siteId): mixed => Entry::find()->id(0)->siteId($siteId)),
            (int) self::site()->id,
        ));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function datesEachSitemapByItsNewestPage(): void
    {
        $this->page('Church House', uri: 'pages/church-house');
        $newest = $this->page('Annex', uri: 'pages/annex');
        $date   = $newest->dateUpdated;

        static::assertEquals(
            [null === $date ? null : DateTimeImmutable::createFromInterface($date)],
            array_map(
                static fn(SitemapLink $link): ?DateTimeImmutable => $link->lastModified,
                $this->service([self::pages()])->index(self::site()),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsNoSitemapForAnUnknownGroupOrPage(): void
    {
        $this->page('Church House', uri: 'pages/church-house');
        $service = $this->service([self::pages()]);

        static::assertSame(
            [[], [], []],
            [
                $service->page(self::site(), groupId: 'section-unknown', page: 1),
                $service->page(self::site(), groupId: 'section-pages', page: 0),
                $service->page(self::site(), groupId: 'section-pages', page: 2),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function groupsEverySingleTogether(): void
    {
        $this->page('Contact', uri: 'contact');

        static::assertSame(
            [self::url('sitemaps/singles-1.xml')],
            array_map(
                static fn(SitemapLink $link): string => $link->url,
                $this->service([self::pages(Section::TYPE_SINGLE)])->index(self::site()),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsServingTheCachedSitemapUntilItsSectionChanges(): void
    {
        $page    = $this->page('Church House', uri: 'pages/church-house');
        $service = $this->service([self::pages()]);
        $before  = self::locations($service->page(self::site(), groupId: 'section-pages', page: 1));
        $this->setUri($page, uri: 'pages/moved');
        $cached = self::locations($service->page(self::site(), groupId: 'section-pages', page: 1));
        Craft::$app->getElements()->invalidateCachesForElement($page);

        static::assertSame(
            [[self::url('pages/church-house')], [self::url('pages/church-house')], [self::url('pages/moved')]],
            [$before, $cached, self::locations($service->page(self::site(), groupId: 'section-pages', page: 1))],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutCategoryGroupsWithoutPagesUrlsOrAProfileThatListsThem(): void
    {
        $listed   = $this->categoryGroup('topics', urls: true, id: 1);
        $unlisted = $this->categoryGroup('tags', urls: true, id: 2);
        $noUrls   = $this->categoryGroup('hidden', urls: false, id: 3);
        $profiles = new ProfileSet([new Profile(
            'tags',
            new ProfileKey(ProfileTarget::CategoryGroup, (string) $unlisted->uid),
            listing: new Listing(sitemap: new SitemapRules(false)),
        )]);
        $service = $this->service([], [$listed, $unlisted, $noUrls], profiles: $profiles);

        static::assertSame([[], []], [
            $service->index(self::site()),
            $service->page(self::site(), groupId: 'category-topics', page: 1),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutEntryTypesTheirProfilesLeaveOut(): void
    {
        $extra = new EntryType([
            'id'     => 999_999,
            'uid'    => 'b4a1c2d3-0000-4000-8000-000000000001',
            'handle' => 'extra',
            'name'   => 'Extra',
        ]);
        $profiles = new ProfileSet([new Profile(
            'extra',
            new ProfileKey(ProfileTarget::EntryType, (string) $extra->uid),
            listing: new Listing(sitemap: new SitemapRules(false)),
        )]);
        $this->page('Church House', uri: 'pages/church-house');

        static::assertSame(
            [self::url('pages/church-house')],
            self::locations($this->service([self::pages(extraTypes: [$extra])], profiles: $profiles)->page(
                self::site(),
                groupId: 'section-pages',
                page: 1,
            )),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutPagesAnEditorOptsOut(): void
    {
        $this->addSeoField();
        $this->page('Listed', uri: 'pages/listed', fields: ['seo' => ['title' => 'Listed']]);
        $this->page('Hidden', uri: 'pages/hidden', fields: ['seo' => ['noindex' => true]]);
        $this->page('Unlisted', uri: 'pages/unlisted', fields: ['seo' => ['excludeFromSitemap' => true]]);
        $this->page('Plain', uri: 'pages/plain');

        static::assertSame(
            [self::url('pages/listed'), self::url('pages/plain')],
            self::locations($this->service([self::pages()], layouts: $this->layouts())->page(
                self::site(),
                groupId: 'section-pages',
                page: 1,
            )),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutPagesWithoutUrls(): void
    {
        $this->page('Church House', uri: 'pages/church-house');
        $this->page('No URL', uri: null);

        static::assertSame(
            [self::url('pages/church-house')],
            self::locations($this->service([self::pages()])->page(self::site(), groupId: 'section-pages', page: 1)),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutSectionsAndSinglesWithoutUrlsOrThatTheirProfilesLeaveOut(): void
    {
        $leftOut = new ProfileSet([new Profile(
            'section',
            self::sectionKey(),
            listing: new Listing(sitemap: new SitemapRules(false)),
        )]);
        $this->page('Church House', uri: 'pages/church-house');

        static::assertSame(
            [[], [], [], []],
            [
                $this->service([self::pages(urls: false)])->index(self::site()),
                $this->service([self::pages(Section::TYPE_SINGLE, urls: false)])->index(self::site()),
                $this->service([self::pages()], profiles: $leftOut)->index(self::site()),
                $this->service([self::pages(Section::TYPE_SINGLE)], profiles: $leftOut)->index(self::site()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsEveryPageWhenNoLayoutHasAnSeoField(): void
    {
        $this->page('Church House', uri: 'pages/church-house');

        static::assertSame(
            [self::url('pages/church-house')],
            self::locations($this->service([self::pages()], layouts: $this->layouts())->page(
                self::site(),
                groupId: 'section-pages',
                page: 1,
            )),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsLivePagesWithUrlsInIdOrder(): void
    {
        $this->page('Church House', uri: 'pages/church-house');
        $this->page('Annex', uri: 'pages/annex');

        static::assertSame(
            [self::url('pages/church-house'), self::url('pages/annex')],
            self::locations($this->service([self::pages()])->page(self::site(), groupId: 'section-pages', page: 1)),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsTheSitesUrlsForOtherPlugins(): void
    {
        $this->page('Church House', uri: 'pages/church-house');
        $service = $this->service([self::pages(), self::pages(Section::TYPE_SINGLE)]);
        $lazy    = new LazyUrlProvider(static fn(): SitemapService => $service);

        static::assertSame(
            [[self::url('pages/church-house'), self::url('pages/church-house')], []],
            [
                array_map(
                    static fn(SiteUrl $url): string => $url->url,
                    iterator_to_array($lazy->urls((int) self::site()->id), preserve_keys: false),
                ),
                iterator_to_array($service->urls(999_999), preserve_keys: false),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function servesEachHostItsOwnCachedSitemaps(): void
    {
        $this->setUpRequestHost();

        try {
            $this->page('Church House', uri: 'pages/church-house');
            $service = $this->service([self::pages()]);
            self::visit('http://a.test');
            $service->index(self::site());
            $service->page(self::site(), groupId: 'section-pages', page: 1);

            self::visit('https://b.test');
            $index = $service->index(self::site());
            $pages = $service->page(self::site(), groupId: 'section-pages', page: 1);
        } finally {
            $this->tearDownRequestHost();
        }

        static::assertSame(
            [1, 1, false],
            [count($index), count($pages), str_contains(serialize([$index, $pages]), 'a.test')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function takesPriorityAndChangeFrequencyFromProfiles(): void
    {
        $profiles = new ProfileSet([new Profile(
            'type',
            self::typeKey(),
            listing: new Listing(sitemap: new SitemapRules(true, 0.7, ChangeFrequency::Monthly)),
        )]);
        $this->page('Church House', uri: 'pages/church-house');

        static::assertEquals(
            new SitemapRules(true, 0.7, ChangeFrequency::Monthly),
            self::first($this->service([self::pages()], profiles: $profiles)->page(
                self::site(),
                groupId: 'section-pages',
                page: 1,
            ))->rules,
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Event::off(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);
        Event::off(Plugin::class, Plugin::EVENT_REGISTER_SITEMAP_GROUPS, [self::class, 'registerGroup']);
        $this->removeSeoFields();
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function categoryGroup(string $handle, bool $urls, int $id): CategoryGroup
    {
        $group = new CategoryGroup([
            'id'     => $id,
            'uid'    => "c0ffee00-0000-4000-8000-00000000000{$id}",
            'handle' => $handle,
            'name'   => $handle,
        ]);
        $group->setSiteSettings([
            (int) self::site()->id => new CategoryGroup_SiteSettings([
                'siteId'    => self::site()->id,
                'hasUrls'   => $urls,
                'uriFormat' => "{$handle}/{slug}",
            ]),
        ]);

        return $group;
    }

    /**
     * @param list<FieldLayout> $layouts
     *
     * @throws Throwable
     */
    private function entries(
        ProfileSet $profiles = new ProfileSet(),
        ?SitemapAlternates $alternates = null,
        array $layouts = [],
    ): SitemapEntries {
        $extract = [Craft::$app->getDb()->getQueryBuilder(), 'jsonExtract'];

        if (! is_callable($extract)) {
            Assert::fail("Craft's query builder reads JSON paths.");
        }

        return new SitemapEntries(
            (new SitemapExclusions(
                $layouts,
                /**
                 * @param list<string> $path
                 */
                static fn(array $path): string => Read::string($extract('elements_sites.content', $path)),
            ))->condition(),
            $profiles,
            $alternates ?? new SitemapAlternates([self::site()], xDefault: true),
            new SitemapImages($profiles, new FieldOverrides()),
            [self::site()],
        );
    }

    /**
     * @return list<FieldLayout>
     *
     * @throws Throwable
     */
    private function layouts(): array
    {
        return [self::pageType()->getFieldLayout()];
    }

    /**
     * Saves a page, sets its fields, then gives it a URI (or none) directly
     * in the database, since the sandbox's section has no URI format.
     *
     * @param array<string, mixed> $fields
     *
     * @throws Exception When the entry can't be saved.
     * @throws Throwable
     */
    private function page(string $title, ?string $uri, array $fields = []): Entry
    {
        $entry = $this->makePage($title);

        if ([] !== $fields) {
            $entry->setFieldValues($fields);

            if (! Craft::$app->getElements()->saveElement($entry)) {
                throw new Exception('The test entry could not be saved.');
            }
        }

        $this->setUri($entry, $uri);

        return $entry;
    }

    /**
     * @param list<Section> $sections
     * @param list<CategoryGroup> $categoryGroups
     * @param list<FieldLayout> $layouts
     *
     * @throws Throwable
     */
    private function service(
        array $sections,
        array $categoryGroups = [],
        ProfileSet $profiles = new ProfileSet(),
        ?SitemapAlternates $alternates = null,
        array $layouts = [],
    ): SitemapService {
        $collector = new CraftTagCollector(Craft::$app->getElements());
        $cache     = Craft::$app->getCache() ?? Assert::fail('Craft has no cache.');

        return new SitemapService(
            new SitemapGroups(new SectionSitemapGroups($sections, $profiles), $categoryGroups, $profiles),
            $this->entries($profiles, $alternates, $layouts),
            new TaggedCache(new YiiTaggedStore($cache, keyPrefix: 'p-seo-test:'), $collector),
            $collector,
            version: uniqid('test-', more_entropy: true),
        );
    }

    /**
     * @throws Throwable
     */
    private function setUri(Entry $entry, ?string $uri): void
    {
        Craft::$app->getDb()
            ->createCommand()
            ->update(
                Table::ELEMENTS_SITES,
                ['uri' => $uri],
                ['elementId' => $entry->id, 'siteId' => $entry->siteId],
            )
            ->execute();
    }
}
