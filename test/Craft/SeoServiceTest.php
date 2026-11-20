<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\elements\Entry;
use Override;
use parallelogram\craftkit\cache\Tag;
use parallelogram\craftkit\craft\CraftTagCollector;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\ElementInputs;
use parallelogram\seo\craft\FieldOverrides;
use parallelogram\seo\craft\ResolvedElements;
use parallelogram\seo\craft\SeoService;
use parallelogram\seo\craft\Services;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\models\Settings;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_column;
use function array_filter;
use function array_slice;
use function count;
use function in_array;

/**
 * Resolving meta for real entries in the sandbox's Pages section, through
 * the service the plugin builds, with its cache.
 *
 * @internal
 */
#[CoversClass(SeoService::class)]
#[CoversClass(ResolvedElements::class)]
#[CoversClass(ElementInputs::class)]
#[CoversClass(Services::class)]
#[Group('integration')]
#[Group('craft')]
final class SeoServiceTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string PROFILE = 'c0ffee00-0000-4000-8000-000000000020';

    private static function context(): PageContext
    {
        return new PageContext(new PageRequest('http://localhost/church-house'));
    }

    /**
     * The Pages section's profile: titles come from the slug.
     *
     * @throws Throwable
     */
    private static function slugProfile(): void
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages');

        Services::profiles()->save(new Profile(
            self::PROFILE,
            new ProfileKey(ProfileTarget::Section, (string) $section?->uid),
            new Chains(new Chain(['slug'])),
        ));
    }

    /**
     * @throws Throwable
     */
    private static function title(?Entry $entry, Settings $settings = new Settings()): string
    {
        return Services::seo($settings)->meta(
            $entry,
            siteId: 1,
            page: self::context(),
            template: new TemplateOverrides(),
        )->title;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function buildsTheGraphWithTheMainEntityAndTheTemplatesNodes(): void
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages');
        Services::profiles()->save(new Profile(
            self::PROFILE,
            new ProfileKey(ProfileTarget::Section, (string) $section?->uid),
            new Chains(new Chain(['slug'])),
            new SchemaMapping('Product', ['sku' => new Chain(['slug'])]),
        ));
        $page       = $this->makePage();
        $page->slug = 'church-house';
        Craft::$app->getElements()->saveElement($page);

        $graph = Services::seo(new Settings())->page(
            $page,
            Craft::$app->getSites()->getPrimarySite(),
            self::context(),
            new TemplateOverrides(),
            [['@id' => 'http://localhost/church-house#primary', 'brand' => 'IF']],
        )->graph;
        $primary = $graph[3] ?? [];

        static::assertSame(
            [['Organization', 'WebSite', 'WebPage', 'Product'], 'church-house', 'church-house', 'IF'],
            [
                array_column($graph, column_key: '@type'),
                $primary['name'] ?? null,
                $primary['sku'] ?? null,
                $primary['brand'] ?? null,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function cachesAnElementsMetaUntilItsSiteChanges(): void
    {
        self::slugProfile();
        $page       = $this->makePage();
        $page->slug = 'church-house';
        Craft::$app->getElements()->saveElement($page);
        $first = self::title($page);

        (new DbSiteValuesRepository())->save(1, new SiteValues('Renamed'));
        $cached = self::title($page);

        Services::editor()->save(1, new SiteValues('Renamed'));

        static::assertSame(['church-house | IF', 'church-house | IF', 'church-house | Renamed'], [
            $first,
            $cached,
            self::title($page),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function logsAPatternItCantRenderAndKeepsTheTitle(): void
    {
        self::slugProfile();
        $page       = $this->makePage();
        $page->slug = 'church-house';
        Craft::$app->getElements()->saveElement($page);
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', patterns: new Patterns('{% if %}')));
        $logger = Craft::getLogger();
        $before = count($logger->messages);

        $title    = self::title($page);
        $warnings = array_filter(
            array_slice($logger->messages, offset: $before),
            /**
             * @param array<array-key, mixed> $message
             */
            static fn(array $message): bool => 'p-seo' === ($message[2] ?? null),
        );

        static::assertSame(['church-house', 1], [$title, count($warnings)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function namesTheHomeCrumbAfterCraftsSiteWhenTheSeoNameIsBlank(): void
    {
        $site   = Craft::$app->getSites()->getPrimarySite();
        $inputs = new ElementInputs(Services::profiles(), new FieldOverrides(), [$site], xDefault: false);

        static::assertEquals(
            [new Crumb($site->getName(), (string) $site->getBaseUrl())],
            $inputs->input($this->makePage(), new SiteValues())->source->links->crumbs,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsTheSitesTracking(): void
    {
        $tracking = new Tracking([new TrackerEntry('ga4', 'G-ABC123')]);
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', tracking: $tracking));

        static::assertEquals($tracking, Services::seo(new Settings())->tracking(1));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function replaysTheTagsItWasResolvedUnder(): void
    {
        self::slugProfile();
        $page      = $this->makePage();
        $collector = new CraftTagCollector(Craft::$app->getElements());
        self::title($page);

        $collector->start();
        self::title($page);
        $tags = $collector->stop()->tags;

        static::assertSame(
            [true, true, true],
            [
                in_array(Tag::element((int) $page->id), $tags, strict: true),
                in_array(Tag::site(1), $tags, strict: true),
                in_array(
                    (new ProfileKey(ProfileTarget::EntryType, (string) $page->getType()->uid))->tag(),
                    $tags,
                    strict: true,
                ),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function resolvesDraftsAndUnsavedEntriesFresh(): void
    {
        self::slugProfile();
        $page        = $this->makePage();
        $draft       = Craft::$app->getDrafts()->createDraft($page);
        $draft->slug = 'draft-slug';
        $new = new Entry(['sectionId' => $page->sectionId, 'typeId' => $page->typeId, 'slug' => 'unsaved-slug']);

        self::title($draft);
        self::title($new);
        (new DbSiteValuesRepository())->save(1, new SiteValues('Changed'));

        static::assertSame(['draft-slug | Changed', 'unsaved-slug | Changed'], [
            self::title($draft),
            self::title($new),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function startsTheTrailAtAnUnknownSitesHomeWithoutAUrl(): void
    {
        $elsewhere     = clone Craft::$app->getSites()->getPrimarySite();
        $elsewhere->id = 999_999;
        $inputs        = new ElementInputs(Services::profiles(), new FieldOverrides(), [$elsewhere], xDefault: false);

        static::assertEquals(
            [new Crumb('IF', '')],
            $inputs->input($this->makePage(), new SiteValues('IF'))->source->links->crumbs,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheSiteForPagesWithoutAnElement(): void
    {
        $settings           = new Settings();
        $settings->xDefault = false;

        static::assertSame(['IF', 'IF'], [self::title(null), self::title(null, $settings)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheSiteNameWithoutAProfileOrTitle(): void
    {
        $settings           = new Settings();
        $settings->xDefault = false;
        $page               = $this->makePage();

        static::assertSame('IF', self::title($page, $settings));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheUnpatternedTitleWhenThePatternIsBroken(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', patterns: new Patterns('{% if %}')));

        static::assertSame('IF', self::title(null));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
