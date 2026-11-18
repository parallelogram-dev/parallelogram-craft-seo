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
use parallelogram\seo\meta\NoOverrides;
use parallelogram\seo\models\Settings;
use parallelogram\seo\values\SiteValuesEditor;
use yii\caching\CacheInterface;

use function array_values;
use function assert;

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

        return new SeoService(
            new DbSiteValuesRepository(),
            new ResolvedElements(
                new ElementInputs(
                    self::profiles(),
                    new NoOverrides(),
                    array_values($app->getSites()->getAllSites()),
                    $settings->xDefault,
                ),
                new ElementResolver(
                    new ObjectTemplatePatterns(self::view(), static function (string $message): void {
                        Craft::warning($message, category: 'p-seo');
                    }),
                    $images,
                ),
                new TaggedCache(new YiiTaggedStore(self::cache(), keyPrefix: 'p-seo:'), $collector),
                $collector,
            ),
            new MetaBuilder($images),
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
