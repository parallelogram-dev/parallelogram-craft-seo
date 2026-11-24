<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use Override;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\PageTracking;
use parallelogram\seo\craft\SitemapRoutes;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\models\Settings;
use parallelogram\seo\Plugin;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\TestAsset\Fake\FieldsElement;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_keys;

/**
 * @internal
 */
#[CoversClass(Plugin::class)]
#[CoversClass(SitemapRoutes::class)]
#[CoversClass(PageTracking::class)]
#[Group('integration')]
#[Group('craft')]
final class PluginTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    #[Test]
    public function addsControlPanelRoutes(): void
    {
        $event = new RegisterUrlRulesEvent();
        Plugin::registerCpRoutes($event);

        static::assertSame(
            [
                'p-seo'                                                 => 'p-seo/values/edit',
                'p-seo/values/<site:{handle}>'                          => 'p-seo/values/edit',
                'p-seo/tracking'                                        => 'p-seo/tracking/edit',
                'p-seo/tracking/<site:{handle}>'                        => 'p-seo/tracking/edit',
                'p-seo/profiles'                                        => 'p-seo/profiles/index',
                'p-seo/profiles/new'                                    => 'p-seo/profiles/edit',
                'p-seo/profiles/<uid:{uid}>'                            => 'p-seo/profiles/edit',
                'p-seo/crawler-files'                                   => 'p-seo/root-file-pages/index',
                'p-seo/crawler-files/<site:{handle}>'                   => 'p-seo/root-file-pages/index',
                'p-seo/crawler-files/<site:{handle}>/<handle:{handle}>' => 'p-seo/root-file-pages/edit',
            ],
            $event->rules,
        );
    }

    #[Test]
    public function addsPermissions(): void
    {
        $event = new RegisterUserPermissionsEvent();
        Plugin::registerPermissions($event);

        static::assertSame(
            [Plugin::PERMISSION_EDIT_VALUES, Plugin::PERMISSION_EDIT_ROOT_FILES, Plugin::PERMISSION_EDIT_TRACKING],
            array_keys(Read::array($event->permissions[0]['permissions'] ?? null)),
        );
    }

    /**
     * The `seo` global's tracking comes from the current site's values, and
     * only in the live environment.
     *
     * @throws Throwable
     */
    #[Test]
    public function outputsTrackingOnlyInTheLiveEnvironment(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', tracking: new Tracking([new TrackerEntry(
            'ga4',
            'G-ABC123',
        )])));
        $view    = self::view();
        $offLive = $view->renderString('{{ seo.trackingBody() }}');
        $this->plugin()->setSettings(['liveEnvironment' => Craft::$app->env ?? '', 'useParallelogramJs' => true]);

        static::assertSame(
            ['', '<script type="application/json" data-defer-tracker="ga4">{"id":"G-ABC123"}</script>'],
            [$offLive, $view->renderString('{{ seo.trackingBody() }}')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rebuildsItsServiceWhenSettingsChange(): void
    {
        $plugin = $this->plugin();
        $before = $plugin->seo();
        $same   = $plugin->seo();
        $plugin->setSettings(['xDefault' => false]);

        static::assertSame([true, false], [$before === $same, $before === $plugin->seo()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function resolvesTheGivenOrMatchedElement(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));
        $element        = new FieldsElement();
        $element->title = 'Nave';

        static::assertSame(
            ['Nave | IF', 'IF'],
            [
                $this->plugin()->resolve($element, new TemplateOverrides())->meta->title,
                $this->plugin()->resolve(null, new TemplateOverrides())->meta->title,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsItsSettings(): void
    {
        $this->setUpCpRequest();

        static::assertStringContainsString(
            'liveEnvironment',
            $this->render($this->get('plugins/edit-plugin-settings', ['handle' => 'p-seo'])),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsSubpagesToThoseAllowed(): void
    {
        $guest = $this->plugin()->getCpNavItem();
        $this->setUpCpRequest();
        $admin = $this->plugin()->getCpNavItem();

        static::assertSame([[], ['values', 'tracking', 'crawlerFiles', 'profiles']], [
            $guest['subnav'] ?? null,
            array_keys(Read::array($admin['subnav'] ?? null)),
        ]);
    }

    /**
     * A fresh instance runs init() as Craft would; handlers and the Twig
     * extension it registers again are ignored as duplicates.
     *
     * @throws Throwable
     */
    #[Test]
    public function startsUp(): void
    {
        $original = Plugin::getInstance();

        try {
            $fresh = new Plugin('p-seo', Craft::$app);
        } finally {
            Plugin::setInstance($original);
        }

        static::assertInstanceOf(Settings::class, $fresh->getSettings());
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
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
