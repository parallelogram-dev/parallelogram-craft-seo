<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\models\Site;
use craft\web\Request;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\models\Settings;
use yii\base\InvalidConfigException;
use yii\web\Response;

/**
 * The page context for the current request. Outside a web request (a queue
 * job rendering a page, say) the page is taken to be the site's home page.
 * A response already set to an error status marks the page as an error page.
 *
 * @internal
 */
final class PageContexts
{
    /**
     * @throws InvalidConfigException When the request URL can't be worked out.
     */
    public static function for(
        object $request,
        Site $site,
        Settings $settings,
        string $environment,
        ?object $response = null,
    ): PageContext {
        return new PageContext(
            $request instanceof Request
                ? new PageRequest($request->getAbsoluteUrl(), $request->getQueryParams(), $request->getPageNum())
                : new PageRequest((string) $site->getBaseUrl()),
            $site->language,
            $settings->isLive($environment),
            $settings->canonicalParamList(),
            $response instanceof Response && $response->getStatusCode() >= 400,
        );
    }
}
