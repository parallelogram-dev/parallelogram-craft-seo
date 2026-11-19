<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\craftkit\craft\CraftInvalidator;
use parallelogram\craftkit\craft\CraftTagCollector;
use parallelogram\craftkit\craft\YiiTaggedStore;
use parallelogram\seo\models\Settings;
use parallelogram\seo\rootfiles\RootFileEditor;
use parallelogram\seo\rootfiles\RootFileSandbox;

/**
 * Builds the root-file services from Craft's own.
 *
 * @internal
 */
final class RootFileServices
{
    public static function config(): RootFileConfig
    {
        return new RootFileConfig(Craft::$app->getProjectConfig(), new CraftInvalidator(Services::cache()));
    }

    public static function editor(): RootFileEditor
    {
        return new RootFileEditor(new DbRootFileBodies(), new CraftInvalidator(Services::cache()));
    }

    public static function renderer(Settings $settings): RootFileRenderer
    {
        return new RootFileRenderer(
            new RootFileSandbox(),
            new DbSiteValuesRepository(),
            Services::seo($settings),
            Services::exclusion(),
        );
    }

    public static function service(Settings $settings): RootFileService
    {
        $collector = new CraftTagCollector(Craft::$app->getElements());

        return new RootFileService(
            new DbRootFileBodies(),
            self::renderer($settings),
            new TaggedCache(new YiiTaggedStore(Services::cache(), keyPrefix: 'p-seo:'), $collector),
            $collector,
        );
    }
}
