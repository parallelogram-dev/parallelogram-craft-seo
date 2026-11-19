<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\web\Request;
use yii\base\InvalidConfigException;

use function hash;

/**
 * A short key for the absolute URLs a request makes, for cache keys.
 *
 * Craft builds URLs from the site's base URL and from aliases such as
 * `@web`, which follow the request's scheme, host and port. Anything cached
 * with absolute URLs in it is keyed with this, so a request on one host or
 * scheme (a plain-HTTP loopback request behind a TLS-terminating proxy, say)
 * never fills the cache for another.
 *
 * @internal
 */
final class UrlScope
{
    /**
     * The key for the current request.
     *
     * @param int|null $siteId The site whose base URL the cached URLs use, or null for URLs that don't use one.
     *
     * @throws InvalidConfigException When the site's base URL can't be read.
     */
    public static function key(?int $siteId = null): string
    {
        $site = null === $siteId ? null : Craft::$app->getSites()->getSiteById($siteId);

        return self::of(Craft::$app->getRequest(), (string) $site?->getBaseUrl());
    }

    /**
     * The key for a request and a site base URL. Console requests have no
     * host, so their URLs depend on the base URL alone.
     */
    public static function of(object $request, string $baseUrl): string
    {
        $host = $request instanceof Request ? (string) $request->getHostInfo() : '';

        return hash('xxh128', "{$host}|{$baseUrl}");
    }
}
