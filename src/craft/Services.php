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
use parallelogram\seo\values\SiteNameFallback;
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
    public static function cache(): CacheInterface
    {
        $cache = Craft::$app->getCache();
        assert(null !== $cache, description: 'Craft always configures a cache component.');

        return $cache;
    }

    public static function editor(): SiteValuesEditor
    {
        return new SiteValuesEditor(new DbSiteValuesRepository(), new CraftInvalidator(self::cache()));
    }

    /**
     * The condition that leaves out elements whose SEO field opts them out of
     * sitemaps or indexing, or null when no layout has the field.
     *
     * @return array<array-key, mixed>|null
     */
    public static function exclusion(): ?array
    {
        $app     = Craft::$app;
        $extract = [$app->getDb()->getQueryBuilder(), 'jsonExtract'];
        assert(is_callable($extract), description: "Craft's MySQL and Postgres query builders read JSON paths.");

        return (new SitemapExclusions(
            array_values($app->getFields()->getAllLayouts()),
            /**
             * @param list<string> $path
             */
            static fn(array $path): string => Read::string($extract('elements_sites.content', $path)),
        ))->condition();
    }

    public static function porter(): ValuesPorter
    {
        return new ValuesPorter(
            array_values(Craft::$app->getSites()->getAllSites()),
            new DbSiteValuesRepository(),
            self::editor(),
            new DbRootFileBodies(),
            RootFileServices::editor(),
        );
    }

    public static function profiles(): ProfileConfig
    {
        return new ProfileConfig(Craft::$app->getProjectConfig(), new CraftInvalidator(self::cache()));
    }

    public static function seo(Settings $settings): SeoService
    {
        $app       = Craft::$app;
        $images    = new SocialImages($settings->socialSizeSet, $settings->imageAltField);
        $collector = new CraftTagCollector($app->getElements());
        $cache     = new TaggedCache(new YiiTaggedStore(self::cache(), keyPrefix: 'p-seo:'), $collector);

        return new SeoService(
            new SiteNameFallback(
                new DbSiteValuesRepository(),
                static fn(int $siteId): string => (string) $app->getSites()->getSiteById($siteId)?->getName(),
            ),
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
                    $settings->descriptionLimit,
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
        $profiles  = self::profiles()->all();
        $collector = new CraftTagCollector($app->getElements());
        $sites     = array_values($app->getSites()->getAllSites());

        return new SitemapService(
            new SitemapGroups(
                new SectionSitemapGroups(array_values($app->getEntries()->getAllSections()), $profiles),
                array_values($app->getCategories()->getAllGroups()),
                $profiles,
            ),
            new SitemapEntries(
                self::exclusion(),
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

    private static function view(): View
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view, in console requests too.");

        return $view;
    }
}
