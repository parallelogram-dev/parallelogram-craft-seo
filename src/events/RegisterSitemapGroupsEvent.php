<?php

declare(strict_types=1);

namespace parallelogram\seo\events;

use parallelogram\seo\craft\SitemapGroup;
use parallelogram\seo\Plugin;
use yii\base\Event;

/**
 * Fired as {@see Plugin::EVENT_REGISTER_SITEMAP_GROUPS} with a site's
 * sitemap groups, so modules can add their own (Commerce products, say) or
 * remove some.
 *
 * @api
 */
final class RegisterSitemapGroupsEvent extends Event
{
    public int $siteId = 0;

    /**
     * @var list<SitemapGroup>
     */
    public array $groups = [];
}
