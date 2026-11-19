<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\web\Controller;
use DOMException;
use parallelogram\seo\craft\Services;
use parallelogram\seo\Plugin;
use parallelogram\seo\sitemaps\SitemapXml;
use yii\base\InvalidConfigException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function assert;

/**
 * Serves the current site's sitemap index and sitemaps as XML, to anyone.
 * Outside the live environment they carry `X-Robots-Tag: noindex`, as the
 * pages they list do.
 *
 * @internal
 */
final class SitemapsController extends Controller
{
    protected array|bool|int $allowAnonymous = true;

    /**
     * @throws DOMException When the XML can't be written.
     * @throws InvalidConfigException When the site's base URL can't be read.
     * @throws SiteNotFoundException When there is no current site.
     */
    public function actionIndex(): Response
    {
        $plugin = $this->plugin();

        return $this->xml(
            SitemapXml::index(Services::sitemaps($plugin->getSettings())->index(
                Craft::$app->getSites()->getCurrentSite(),
            )),
            $plugin,
        );
    }

    /**
     * @throws DOMException When the XML can't be written.
     * @throws InvalidConfigException When an element's profile keys can't be read.
     * @throws NotFoundHttpException When the site has no such sitemap.
     * @throws SiteNotFoundException When there is no current site.
     */
    public function actionPage(string $group, int $page): Response
    {
        $plugin = $this->plugin();
        $urls   = Services::sitemaps($plugin->getSettings())->page(
            Craft::$app->getSites()->getCurrentSite(),
            $group,
            $page,
        );

        if ([] === $urls) {
            throw new NotFoundHttpException('No such sitemap.');
        }

        return $this->xml(SitemapXml::urlset($urls), $plugin);
    }

    private function plugin(): Plugin
    {
        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');

        return $plugin;
    }

    private function xml(string $xml, Plugin $plugin): Response
    {
        $response         = $this->response;
        $response->format = Response::FORMAT_RAW;
        $response->data   = $xml;
        $response->getHeaders()->set('Content-Type', value: 'application/xml; charset=UTF-8');

        if (! $plugin->getSettings()->isLive(Craft::$app->env ?? '')) {
            $response->getHeaders()->set('X-Robots-Tag', value: 'noindex');
        }

        return $response;
    }
}
