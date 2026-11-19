<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\db\Table;
use craft\elements\Entry;
use craft\helpers\UrlHelper;
use craft\models\Site;
use Override;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\RootFileRenderer;
use parallelogram\seo\craft\RootFileService;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\craft\SandboxEntries;
use parallelogram\seo\craft\SeoService;
use parallelogram\seo\craft\Services;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFiles;
use parallelogram\seo\rootfiles\Serving;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\test\Trait\UsesSeoFieldTrait;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use Twig\Error\SyntaxError;
use yii\base\Exception;

use function str_contains;

/**
 * Serving root files through the plugin's real wiring. The sandbox's pages
 * have no URL format or title field, so pages that llms.txt lists get a URI
 * set directly in the database and are told apart by URL.
 *
 * @internal
 */
#[CoversClass(RootFileService::class)]
#[CoversClass(RootFileRenderer::class)]
#[CoversClass(SandboxEntries::class)]
#[CoversClass(RootFileServices::class)]
#[CoversClass(SeoService::class)]
#[CoversClass(Services::class)]
#[CoversClass(Serving::class)]
#[Group('integration')]
#[Group('craft')]
final class RootFileServiceTest extends TestCase
{
    use UsesCraftAppTrait;
    use UsesSeoFieldTrait;

    private const string LIST_PAGES = '{% for page in craft.entries("pages", 0) %}{{ page.title }}{{ page.url }}|{{ page.description }}|{{ page.updated is empty ? "-" : "dated" }}{% endfor %}';

    /**
     * @throws Exception
     */
    private static function builtIn(string $handle): RootFile
    {
        return (new RootFiles(RootFiles::builtIn()))->byHandle($handle) ?? throw new Exception("No {$handle} file.");
    }

    private static function live(): Serving
    {
        return new Serving('production', live: true);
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
    #[Test]
    public function fallsBackToTheDefaultWhenABodyFailsOutsideDevMode(): void
    {
        (new DbRootFileBodies())->save(1, handle: 'robots', body: '{% if %}');

        static::assertStringStartsWith(
            "User-agent: *\nDisallow: /cpresources/\n",
            (string) $this->service()->serve(self::builtIn('robots'), self::site(), self::live()),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutPagesAnEditorOptsOut(): void
    {
        $this->addSeoField();
        $this->page('Listed', uri: 'pages/listed');
        $this->page('Hidden', uri: 'pages/hidden', fields: ['seo' => ['noindex' => true]]);

        static::assertStringNotContainsString(
            'hidden',
            (string) $this->service()->serve(
                new RootFile(
                    'pages',
                    'pages.txt',
                    defaultBody: '{% for page in craft.entries("pages") %}{{ page.url }} {% endfor %}',
                ),
                self::site(),
                self::live(),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsAnIndexablePageWithItsDescription(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', new Defaults('Architecture.')));
        $this->page('Nave', uri: 'pages/nave');
        $this->makePage('Unlinked');

        static::assertSame(
            UrlHelper::siteUrl('pages/nave') . '|Architecture.|dated',
            $this->service()->serve(
                new RootFile('pages', 'pages.txt', defaultBody: self::LIST_PAGES),
                self::site(),
                self::live(),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function locksRobotsOutsideTheLiveEnvironment(): void
    {
        (new DbRootFileBodies())->save(1, handle: 'robots', body: "User-agent: *\nDisallow:\n");

        static::assertSame(
            RootFile::LOCKED_ROBOTS,
            $this->service()->serve(self::builtIn('robots'), self::site(), new Serving('staging')),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersTheDefaultUntilTheSiteSavesItsOwn(): void
    {
        $service = $this->service();
        $default = $service->serve(self::builtIn('robots'), self::site(), self::live());
        RootFileServices::editor()->save(1, handle: 'robots', body: "User-agent: *\nDisallow: /private\n");

        static::assertSame(
            [true, "User-agent: *\nDisallow: /private\n"],
            [
                str_contains((string) $default, 'Sitemap: '),
                $service->serve(self::builtIn('robots'), self::site(), self::live()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function servesCachedOutputUntilWhatItUsedChanges(): void
    {
        $service = $this->service();
        $humans  = self::builtIn('humans');
        (new DbSiteValuesRepository())->save(1, new SiteValues('Before'));
        $first = $service->serve($humans, self::site(), self::live());
        (new DbSiteValuesRepository())->save(1, new SiteValues('Unannounced'));
        $cached = $service->serve($humans, self::site(), self::live());
        Services::editor()->save(1, new SiteValues('After'));

        static::assertSame(
            [true, true, true],
            [
                str_contains((string) $first, 'Name: Before'),
                $first === $cached,
                str_contains((string) $service->serve($humans, self::site(), self::live()), 'Name: After'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function servesNothingForAnEmptyBodyOrAnotherEnvironment(): void
    {
        $service = $this->service();
        $failing = new RootFile('broken', 'broken.txt', defaultBody: '{% if %}');
        RootFileServices::editor()->save(1, handle: 'llms', body: ' ');

        static::assertSame(
            [null, null, null, null],
            [
                $service->serve(self::builtIn('security'), self::site(), self::live()),
                $service->serve(self::builtIn('llms'), self::site(), self::live()),
                $service->serve(
                    new RootFile('x', 'x.txt', environments: ['staging'], defaultBody: 'x'),
                    self::site(),
                    self::live(),
                ),
                $service->serve($failing, self::site(), self::live()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsRenderErrorsInDevMode(): void
    {
        $this->expectException(SyntaxError::class);

        $this->service()->serve(
            new RootFile('broken', 'broken.txt', defaultBody: '{% if %}'),
            self::site(),
            new Serving('production', live: true, devMode: true),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheSiteNameWhenNoSeoNameIsSet(): void
    {
        static::assertStringContainsString(
            'Name: ' . self::site()->getName(),
            (string) $this->service()->serve(self::builtIn('humans'), self::site(), self::live()),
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
        $this->removeSeoFields();
        $this->tearDownCraft();
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @throws Throwable
     */
    private function page(string $title, string $uri, array $fields = []): Entry
    {
        $entry = $this->makePage($title);

        if ([] !== $fields) {
            $entry->setFieldValues($fields);
            Craft::$app->getElements()->saveElement($entry);
        }

        Craft::$app->getDb()
            ->createCommand()
            ->update(Table::ELEMENTS_SITES, ['uri' => $uri], ['elementId' => $entry->id, 'siteId' => $entry->siteId])
            ->execute();

        return $entry;
    }

    /**
     * @throws Throwable
     */
    private function service(): RootFileService
    {
        return RootFileServices::service($this->plugin()->getSettings());
    }
}
