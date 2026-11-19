<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Closure;
use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use parallelogram\craftkit\craft\UrlProviders;
use parallelogram\seo\sitemaps\SitemapPaths;
use yii\base\Event;

/**
 * Serves `sitemap.xml` and `sitemaps/{group}-{page}.xml` on every site, and
 * offers the sitemaps' URLs to other plugins through craft-kit's URL
 * providers. The sitemap service is only built when it's needed.
 *
 * @internal
 */
final class SitemapRoutes
{
    /**
     * @param Closure(): SitemapService $sitemaps
     */
    public static function register(Closure $sitemaps): void
    {
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, [self::class, 'rules']);
        UrlProviders::register(new LazyUrlProvider($sitemaps));
    }

    public static function rules(RegisterUrlRulesEvent $event): void
    {
        $event->rules[SitemapPaths::INDEX]  = 'p-seo/sitemaps/index';
        $event->rules[SitemapPaths::rule()] = 'p-seo/sitemaps/page';
    }
}
