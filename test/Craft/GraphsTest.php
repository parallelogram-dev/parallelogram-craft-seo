<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\elements\Asset;
use craft\errors\SiteNotFoundException;
use craft\events\DefineAssetUrlEvent;
use craft\models\Site;
use Override;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\craftkit\craft\CraftTagCollector;
use parallelogram\craftkit\craft\YiiTaggedStore;
use parallelogram\seo\craft\Graphs;
use parallelogram\seo\craft\Logos;
use parallelogram\seo\events\ModifyGraphEvent;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\Plugin;
use parallelogram\seo\schema\Entity;
use parallelogram\seo\test\TestAsset\Factory\GraphFactory;
use parallelogram\seo\test\TestAsset\Fake\FieldsElement;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;

use function array_column;

/**
 * The site facts, logo and modify event around a page's JSON-LD graph, in
 * the sandbox site. The test volume has no public URLs, so images get one
 * from an event handler, the way a CDN plugin would provide it.
 *
 * @internal
 */
#[CoversClass(Graphs::class)]
#[CoversClass(ModifyGraphEvent::class)]
#[CoversClass(Logos::class)]
#[Group('integration')]
#[Group('craft')]
final class GraphsTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * Gives every asset a CDN URL.
     */
    public static function cdnUrl(DefineAssetUrlEvent $event): void
    {
        $asset = $event->sender;

        if ($asset instanceof Asset) {
            $event->url = "https://cdn.example.test/{$asset->filename}";
        }
    }

    /**
     * Retypes the main entity and drops the WebSite node.
     */
    public static function modify(ModifyGraphEvent $event): void
    {
        $graph = [];

        foreach ($event->graph as $node) {
            if ('WebSite' === ($node['@type'] ?? null)) {
                continue;
            }

            $graph[] = 'Product' === ($node['@type'] ?? null) ? ['@type' => 'Place'] + $node : $node;
        }

        $event->graph = $graph;
    }

    private static function logos(): Logos
    {
        $cache = Craft::$app->getCache() ?? Assert::fail('Craft has no cache.');

        return new Logos(new TaggedCache(
            new YiiTaggedStore($cache, keyPrefix: 'p-seo-test:'),
            new CraftTagCollector(Craft::$app->getElements()),
        ));
    }

    /**
     * @throws SiteNotFoundException
     */
    private static function site(): Site
    {
        return Craft::$app->getSites()->getPrimarySite();
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function describesTheSiteWithItsLogoAtItsOwnSize(): void
    {
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);
        $logo = $this->makeImage(400, height: 120, filename: 'logo.jpg');
        $site = Graphs::site(
            self::site(),
            new SiteValues('IF', identity: new Identity(logoId: (int) $logo->id)),
            self::logos(),
        );

        static::assertEquals(
            ['IF', new SocialImage("https://cdn.example.test/{$logo->filename}", 400, 120, null)],
            [$site->name, $site->logo],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function givesNoLogoForAFileThatIsNotAnImageOrHasNoUrl(): void
    {
        $image = $this->makeImage();
        $text  = $this->makeTextFile();
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);

        $fromText = Graphs::site(
            self::site(),
            new SiteValues('IF', identity: new Identity(logoId: (int) $text->id)),
            self::logos(),
        );
        Event::off(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);
        $noUrl = Graphs::site(
            self::site(),
            new SiteValues('IF', identity: new Identity(logoId: (int) $image->id)),
            self::logos(),
        );

        static::assertSame([null, null], [$fromText->logo, $noUrl->logo]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheLogoCachedUntilTheAssetChanges(): void
    {
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);
        $logo  = $this->makeImage(400, height: 120, filename: 'logo.jpg');
        $logos = self::logos();
        $first = $logos->logo((int) $logo->id);
        Event::off(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'cdnUrl']);
        $cached = $logos->logo((int) $logo->id);
        Craft::$app->getElements()->invalidateCachesForElement($logo);

        static::assertEquals(
            [new SocialImage("https://cdn.example.test/{$logo->filename}", 400, 120, null), $first, null],
            [$first, $cached, $logos->logo((int) $logo->id)],
        );
    }

    #[Test]
    public function letsModulesChangeTheGraph(): void
    {
        Event::on(Plugin::class, Plugin::EVENT_MODIFY_GRAPH, [self::class, 'modify']);
        $graph = Graphs::graph(
            GraphFactory::site(),
            GraphFactory::meta(),
            new Entity('Product', 'Church House'),
            new FieldsElement(),
            [['@type' => 'Event', 'name' => 'Open house']],
        );

        static::assertSame(
            ['ProfessionalService', 'WebPage', 'BreadcrumbList', 'Place', 'Event'],
            array_column($graph, column_key: '@type'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function namesTheSiteAfterCraftsSiteWhenTheSeoNameIsBlank(): void
    {
        static::assertSame(self::site()->getName(), Graphs::site(self::site(), new SiteValues(), self::logos())->name);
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
        Event::off(Plugin::class, Plugin::EVENT_MODIFY_GRAPH, [self::class, 'modify']);
        $this->tearDownCraft();
    }
}
