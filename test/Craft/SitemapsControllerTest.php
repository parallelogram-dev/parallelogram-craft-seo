<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\db\Table;
use craft\elements\db\EntryQuery;
use craft\elements\Entry;
use craft\events\RegisterUrlRulesEvent;
use craft\helpers\UrlHelper;
use Override;
use parallelogram\craftkit\craft\UrlProviders;
use parallelogram\craftkit\urls\SiteUrl;
use parallelogram\seo\controllers\SitemapsController;
use parallelogram\seo\craft\Services;
use parallelogram\seo\craft\SitemapGroup;
use parallelogram\seo\craft\SitemapRoutes;
use parallelogram\seo\craft\SitemapService;
use parallelogram\seo\events\RegisterSitemapGroupsEvent;
use parallelogram\seo\Plugin;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function array_map;
use function is_string;

/**
 * The sitemap routes and responses, through the plugin's real wiring. The
 * sandbox's own section has no URLs, so pages reach the sitemaps through a
 * module's group, with a URI set directly in the database.
 *
 * @internal
 */
#[CoversClass(SitemapsController::class)]
#[CoversClass(SitemapRoutes::class)]
#[CoversClass(SitemapService::class)]
#[CoversClass(Services::class)]
#[CoversClass(Plugin::class)]
#[Group('integration')]
#[Group('craft')]
final class SitemapsControllerTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * Adds every page in the Pages section, as a module would.
     *
     * @throws Throwable
     */
    public static function registerGroup(RegisterSitemapGroupsEvent $event): void
    {
        $section         = Craft::$app->getEntries()->getSectionByHandle('pages');
        $sectionId       = (int) $section?->id;
        $event->groups[] = new SitemapGroup(
            'custom-pages',
            static fn(int $siteId): EntryQuery => Entry::find()->sectionId($sectionId)->siteId($siteId),
        );
    }

    /**
     * @throws Throwable
     */
    private static function body(Response $response): string
    {
        return is_string($response->data) ? $response->data : Assert::fail('The response has no XML.');
    }

    /**
     * @throws Throwable
     */
    private static function siteId(): int
    {
        return (int) Craft::$app->getSites()->getPrimarySite()->id;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function asksSearchEnginesNotToIndexSitemapsOutsideTheLiveEnvironment(): void
    {
        $headers = $this->get('p-seo/sitemaps/index')->getHeaders();

        static::assertSame(
            ['application/xml; charset=UTF-8', 'noindex'],
            [$headers->get('Content-Type'), $headers->get('X-Robots-Tag')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsNoSitemapForAGroupTheSiteDoesNotHave(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('No such sitemap.');

        $this->get('p-seo/sitemaps/page', ['group' => 'section-pages', 'page' => 1]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function givesTheIndexUrlForRobotsTxt(): void
    {
        static::assertSame(
            UrlHelper::siteUrl('sitemap.xml', siteId: self::siteId()),
            SitemapService::indexUrl(self::siteId()),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTheRobotsHeaderOffInTheLiveEnvironment(): void
    {
        $this->plugin()->setSettings(['liveEnvironment' => (string) Craft::$app->env]);

        static::assertNull($this->get('p-seo/sitemaps/index')->getHeaders()->get('X-Robots-Tag'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function offersTheSitemapsUrlsToOtherPlugins(): void
    {
        Event::on(Plugin::class, Plugin::EVENT_REGISTER_SITEMAP_GROUPS, [self::class, 'registerGroup']);
        $this->page('Church House', uri: 'pages/church-house');

        static::assertSame(
            [UrlHelper::siteUrl('pages/church-house', siteId: self::siteId())],
            array_map(
                static fn(SiteUrl $url): string => $url->url,
                UrlProviders::collect()->urlsForSite(self::siteId()),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function routesSitemapUrlsToTheController(): void
    {
        $event = new RegisterUrlRulesEvent();
        SitemapRoutes::rules($event);

        static::assertSame(
            [
                'sitemap.xml'                                               => 'p-seo/sitemaps/index',
                'sitemaps/<group:[a-z]+(?:-[A-Za-z0-9_]+)?>-<page:\d+>.xml' => 'p-seo/sitemaps/page',
            ],
            $event->rules,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function servesAGroupsSitemapAndListsItInTheIndex(): void
    {
        Event::on(Plugin::class, Plugin::EVENT_REGISTER_SITEMAP_GROUPS, [self::class, 'registerGroup']);
        $this->page('Church House', uri: 'pages/church-house');

        static::assertStringContainsString(
            '<loc>' . UrlHelper::siteUrl('pages/church-house', siteId: self::siteId()) . '</loc>',
            self::body($this->get('p-seo/sitemaps/page', ['group' => 'custom-pages', 'page' => 1]))
                . self::body($this->get('p-seo/sitemaps/index')),
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->resetResponse();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Event::off(Plugin::class, Plugin::EVENT_REGISTER_SITEMAP_GROUPS, [self::class, 'registerGroup']);
        $this->resetResponse();
        $this->tearDownCraft();
    }

    /**
     * @param array<string, mixed> $params
     *
     * @throws Throwable
     */
    private function get(string $route, array $params = []): Response
    {
        $response = Craft::$app->runAction($route, $params);

        return $response instanceof Response ? $response : Assert::fail('No response.');
    }

    /**
     * @throws Throwable
     */
    private function page(string $title, string $uri): Entry
    {
        $entry = $this->makePage($title);
        Craft::$app->getDb()
            ->createCommand()
            ->update(
                Table::ELEMENTS_SITES,
                ['uri' => $uri],
                ['elementId' => $entry->id, 'siteId' => $entry->siteId],
            )
            ->execute();

        return $entry;
    }

    /**
     * @throws Throwable
     */
    private function resetResponse(): void
    {
        $response = Craft::$app->getResponse();

        if (! $response instanceof Response) {
            return;
        }

        $response->getHeaders()->removeAll();
        $response->format = Response::FORMAT_HTML;
        $response->data   = null;
    }
}
