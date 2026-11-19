<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\helpers\Cp;
use craft\models\Site;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\support\Read;
use yii\web\NotFoundHttpException;

use function is_file;

/**
 * Finds the root file and site a control panel request is about.
 *
 * @internal
 */
final class RootFileLookup
{
    /**
     * @throws NotFoundHttpException When no file has that handle.
     */
    public static function file(string $handle): RootFile
    {
        return (
            RootFileServices::config()->all()->byHandle($handle) ?? throw new NotFoundHttpException(
                'Root file not found.',
            )
        );
    }

    /**
     * Whether a file in the web root shadows the plugin's route, so the web
     * server serves that instead.
     */
    public static function isShadowed(RootFile $file): bool
    {
        $webroot = Craft::getAlias('@webroot', throwException: false);

        return false !== $webroot && is_file("{$webroot}/{$file->path}");
    }

    /**
     * The site with the given handle, or the control panel's selected site.
     *
     * @throws NotFoundHttpException When no site has that handle.
     */
    public static function site(?string $handle): Site
    {
        $site = null === $handle ? Cp::requestedSite() : Craft::$app->getSites()->getSiteByHandle($handle);

        return $site ?? throw new NotFoundHttpException('Site not found.');
    }

    /**
     * @throws NotFoundHttpException When no site has that ID.
     */
    public static function siteById(mixed $id): Site
    {
        return (
            Craft::$app->getSites()->getSiteById((int) Read::scalar($id)) ?? throw new NotFoundHttpException(
                'Site not found.',
            )
        );
    }
}
