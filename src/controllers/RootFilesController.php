<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\web\Controller;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\Plugin;
use parallelogram\seo\rootfiles\Serving;
use Twig\Error\Error;
use yii\base\Exception;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function assert;

/**
 * Serves root files such as robots.txt on the front end, to anyone.
 *
 * @internal
 */
final class RootFilesController extends Controller
{
    /**
     * How long browsers and CDNs may keep a served file, in seconds.
     */
    public const int MAX_AGE = 3600;

    protected array|bool|int $allowAnonymous = true;

    /**
     * Serves the root file at the requested path on the current site.
     *
     * @throws Error When the body fails to render in dev mode.
     * @throws Exception When the sitemap's URL can't be made.
     * @throws NotFoundHttpException When the site doesn't serve that file here.
     * @throws SiteNotFoundException When there is no current site.
     */
    public function actionServe(string $path): Response
    {
        $settings = $this->plugin()->getSettings();
        $env      = Craft::$app->env ?? '';
        $file     = RootFileServices::config()->all()->byPath($path);
        $body     = null === $file
            ? null
            : RootFileServices::service($settings)->serve(
                $file,
                Craft::$app->getSites()->getCurrentSite(),
                new Serving($env, $settings->isLive($env), Craft::$app->getConfig()->getGeneral()->devMode),
            );

        if (null === $file || null === $body) {
            throw new NotFoundHttpException('No such file.');
        }

        $response         = $this->response;
        $response->format = Response::FORMAT_RAW;
        $response->data   = $body;
        $response->getHeaders()
            ->set('Content-Type', value: $file->contentType)
            ->set('Cache-Control', value: 'public, max-age=' . self::MAX_AGE);

        return $response;
    }

    private function plugin(): Plugin
    {
        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');

        return $plugin;
    }
}
