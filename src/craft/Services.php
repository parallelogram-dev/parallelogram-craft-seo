<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\web\View;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\craftkit\craft\CraftInvalidator;
use parallelogram\craftkit\craft\CraftTagCollector;
use parallelogram\craftkit\craft\YiiTaggedStore;
use parallelogram\seo\meta\ElementResolver;
use parallelogram\seo\meta\MetaBuilder;
use parallelogram\seo\models\Settings;
use parallelogram\seo\support\Read;
use parallelogram\seo\values\SiteValuesEditor;
use yii\caching\CacheInterface;

use function array_values;
use function assert;
use function is_callable;

/**
 * Builds the plugin's services from Craft's own.
 *
 * @internal
 */
final class Services
{
    public static function editor(): SiteValuesEditor
    {
        return new SiteValuesEditor(new DbSiteValuesRepository(), new CraftInvalidator(self::cache()));
    }

    public static function porter(): ValuesPorter
    {
        return new ValuesPorter(
            array_values(Craft::$app->getSites()->getAllSites()),
            new DbSiteValuesRepository(),
            self::editor(),
        );
    }

    public static function profiles(): ProfileConfig
    {
        return new ProfileConfig(Craft::$app->getProjectConfig(), new CraftInvalidator(self::cache()));
    }

    public static function seo(Settings $settings): SeoService
    {
        $app       = Craft::$app;
        $images    = new SocialImages($settings->socialSizeSet);
        $collector = new CraftTagCollector($app->getElements());
        $cache     = new TaggedCache(new YiiTaggedStore(self::cache(), keyPrefix: 'p-seo:'), $collector);

        return new SeoService(
            new DbSiteValuesRepository(),
            new ResolvedElements(
                new ElementInputs(
                    self::profiles(),
                    new FieldOverrides(),
                    array_values($app->getSites()->getAllSites()),
                    $settings->xDefault,
                ),
                new ElementResolver(
                    new ObjectTemplatePatterns(self::view(), static function (string $message): void {
                        Craft::warning($message, category: 'p-seo');
                    }),
                    $images,
                ),
                $cache,
                $collector,
            ),
            new MetaBuilder($images),
            new Logos($cache),
        );
    }

    public static function sitemaps(Settings $settings): SitemapService
    {
        $app       = Craft::$app;
        $extract   = [$app->getDb()->getQueryBuilder(), 'jsonExtract'];
        $profiles  = self::profiles()->all();
        $collector = new CraftTagCollector($app->getElements());
        $sites     = array_values($app->getSites()->getAllSites());
        assert(is_callable($extract), description: "Craft's MySQL and Postgres query builders read JSON paths.");

        return new SitemapService(
            new SitemapGroups(
                new SectionSitemapGroups(array_values($app->getEntries()->getAllSections()), $profiles),
                array_values($app->getCategories()->getAllGroups()),
                $profiles,
            ),
            new SitemapEntries(
                (new SitemapExclusions(
                    array_values($app->getFields()->getAllLayouts()),
                    /**
                     * @param list<string> $path
                     */
                    static fn(array $path): string => Read::string($extract('elements_sites.content', $path)),
                ))->condition(),
                $profiles,
                new SitemapAlternates($sites, $settings->xDefault),
                new SitemapImages($profiles, new FieldOverrides()),
                $sites,
            ),
            new TaggedCache(new YiiTaggedStore(self::cache(), keyPrefix: 'p-seo:'), $collector),
            $collector,
            Read::scalar($app->getProjectConfig()->get('dateModified')),
        );
    }

    private static function cache(): CacheInterface
    {
        $cache = Craft::$app->getCache();
        assert(null !== $cache, description: 'Craft always configures a cache component.');

        return $cache;
    }

    private static function view(): View
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view, in console requests too.");

        return $view;
    }
}
