<?php

declare(strict_types=1);

namespace parallelogram\seo;

use Craft;
use craft\base\ElementInterface;
use craft\base\Plugin as BasePlugin;
use craft\errors\SiteNotFoundException;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\services\Fields;
use craft\services\UserPermissions;
use craft\web\UrlManager;
use craft\web\View;
use Override;
use parallelogram\craftkit\craft\cp\CpUi;
use parallelogram\seo\craft\MatchedElement;
use parallelogram\seo\craft\PageContexts;
use parallelogram\seo\craft\PageTracking;
use parallelogram\seo\craft\RootFileRoutes;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\craft\SeoService;
use parallelogram\seo\craft\Services;
use parallelogram\seo\craft\SitemapRoutes;
use parallelogram\seo\craft\SitemapService;
use parallelogram\seo\craft\TrackerTypeRegistry;
use parallelogram\seo\events\ModifyGraphEvent;
use parallelogram\seo\events\RegisterSitemapGroupsEvent;
use parallelogram\seo\fields\SeoField;
use parallelogram\seo\meta\Page;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\models\Settings;
use parallelogram\seo\tracking\TrackingOutput;
use parallelogram\seo\twig\SeoExtension;
use parallelogram\seo\twig\SeoVariable;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Event;
use yii\base\Exception;
use yii\base\InvalidConfigException;

use function assert;

/**
 * Parallelogram SEO: meta tags, Open Graph, hreflang links, JSON-LD,
 * sitemaps, root files and tracking from fallback profiles that deploy with
 * the code, and site values editors manage.
 *
 * @api
 *
 * @method Settings getSettings()
 */
final class Plugin extends BasePlugin
{
    /**
     * Fired with a {@see ModifyGraphEvent} before a page's JSON-LD graph is
     * rendered, so modules can add, change or remove nodes.
     */
    public const string EVENT_MODIFY_GRAPH = 'modifyGraph';

    /**
     * Fired with a {@see RegisterSitemapGroupsEvent} for each site's sitemap
     * groups, so modules can add their own (Commerce product types, say) or
     * remove some.
     */
    public const string EVENT_REGISTER_SITEMAP_GROUPS = 'registerSitemapGroups';

    /**
     * Fired with a {@see \parallelogram\seo\events\RegisterTrackerTypesEvent} before editors
     * pick trackers and pages output them, so modules can add kinds of
     * tracker or change the built-in ones.
     */
    public const string EVENT_REGISTER_TRACKER_TYPES = TrackerTypeRegistry::EVENT;

    public const string PERMISSION_EDIT_ROOT_FILES = 'p-seo:editRootFiles';

    public const string PERMISSION_EDIT_TRACKING = 'p-seo:editTracking';

    public const string PERMISSION_EDIT_VALUES = 'p-seo:editValues';

    public bool $hasCpSection = true;

    public bool $hasCpSettings = true;

    public string $schemaVersion = '0.1.0';

    private ?SeoService $seoService = null;

    public static function registerCpRoutes(RegisterUrlRulesEvent $event): void
    {
        $event->rules['p-seo']                                                 = 'p-seo/values/edit';
        $event->rules['p-seo/values/<site:{handle}>']                          = 'p-seo/values/edit';
        $event->rules['p-seo/tracking']                                        = 'p-seo/tracking/edit';
        $event->rules['p-seo/tracking/<site:{handle}>']                        = 'p-seo/tracking/edit';
        $event->rules['p-seo/profiles']                                        = 'p-seo/profiles/index';
        $event->rules['p-seo/profiles/new']                                    = 'p-seo/profiles/edit';
        $event->rules['p-seo/profiles/<uid:{uid}>']                            = 'p-seo/profiles/edit';
        $event->rules['p-seo/crawler-files']                                   = 'p-seo/root-file-pages/index';
        $event->rules['p-seo/crawler-files/<site:{handle}>']                   = 'p-seo/root-file-pages/index';
        $event->rules['p-seo/crawler-files/<site:{handle}>/<handle:{handle}>'] = 'p-seo/root-file-pages/edit';
    }

    public static function registerPermissions(RegisterUserPermissionsEvent $event): void
    {
        $event->permissions[] = [
            'heading'     => 'Parallelogram SEO',
            'permissions' => [
                self::PERMISSION_EDIT_VALUES     => ['label' => 'Edit SEO values'],
                self::PERMISSION_EDIT_ROOT_FILES => [
                    'label' => 'Edit site crawler files (robots.txt, llms.txt and so on)',
                ],
                self::PERMISSION_EDIT_TRACKING   => ['label' => 'Edit tracking and consent defaults'],
            ],
        ];
    }

    private static function view(): View
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view, in console requests too.");

        return $view;
    }

    /**
     * Adds the subpages the current user may open.
     *
     * @return array<array-key, mixed>|null
     */
    #[Override]
    public function getCpNavItem(): ?array
    {
        $item   = parent::getCpNavItem() ?? [];
        $user   = Craft::$app->getUser();
        $subnav = [];

        if ($user->checkPermission(self::PERMISSION_EDIT_VALUES)) {
            $subnav['values'] = ['label' => 'Site values', 'url' => 'p-seo'];
        }

        if ($user->checkPermission(self::PERMISSION_EDIT_TRACKING)) {
            $subnav['tracking'] = ['label' => 'Tracking', 'url' => 'p-seo/tracking'];
        }

        if ($user->checkPermission(self::PERMISSION_EDIT_ROOT_FILES)) {
            $subnav['crawlerFiles'] = ['label' => 'Site crawler files', 'url' => 'p-seo/crawler-files'];
        }

        if ($user->getIsAdmin()) {
            $subnav['profiles'] = ['label' => 'Profiles', 'url' => 'p-seo/profiles'];
        }

        return ['subnav' => $subnav] + $item;
    }

    #[Override]
    public function init(): void
    {
        parent::init();

        CpUi::register($this);
        Services::profiles()->register();
        RootFileServices::config()->register();
        (new RootFileRoutes(RootFileServices::config(...)))->register();
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, [self::class, 'registerCpRoutes']);
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            static function (RegisterComponentTypesEvent $event): void {
                $event->types[] = SeoField::class;
            },
        );
        Event::on(
            UserPermissions::class,
            UserPermissions::EVENT_REGISTER_PERMISSIONS,
            [self::class, 'registerPermissions'],
        );
        SitemapRoutes::register(fn(): SitemapService => Services::sitemaps($this->getSettings()));
        self::view()
            ->registerTwigExtension(new SeoExtension(new SeoVariable(
                $this->resolve(...),
                /** @throws SiteNotFoundException When there is no current site. */
                fn(): ?TrackingOutput => PageTracking::current(
                    $this->getSettings(),
                    $this->seo(),
                    TrackerTypeRegistry::from($this),
                ),
            )));
    }

    /**
     * Resolves the meta and JSON-LD for the given element (or the one the URL
     * matched) on the current site and request.
     *
     * @param list<array<array-key, mixed>> $nodes Nodes the template added with `seo.schema(...)`.
     *
     * @throws InvalidConfigException When the request, the element's profile keys or the logo's URL can't be read.
     * @throws SiteNotFoundException When there is no current site.
     */
    public function resolve(?ElementInterface $element, TemplateOverrides $overrides, array $nodes = []): Page
    {
        $element ??= MatchedElement::from(Craft::$app->getUrlManager());
        $site    = Craft::$app->getSites()->getCurrentSite();

        return $this->seo()->page(
            $element,
            $site,
            PageContexts::for(
                Craft::$app->getRequest(),
                $site,
                $this->getSettings(),
                Craft::$app->env ?? '',
                Craft::$app->getResponse(),
            ),
            $overrides,
            $nodes,
        );
    }

    public function seo(): SeoService
    {
        return $this->seoService ??= Services::seo($this->getSettings());
    }

    /**
     * Applies new settings and drops the service built from the old ones.
     *
     * @param array<array-key, mixed> $settings
     */
    #[Override]
    public function setSettings(array $settings): void
    {
        parent::setSettings($settings);
        $this->seoService = null;
    }

    #[Override]
    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }

    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError When the settings template is broken.
     */
    #[Override]
    protected function settingsHtml(): ?string
    {
        return self::view()->renderTemplate('p-seo/_settings', ['settings' => $this->getSettings()]);
    }
}
