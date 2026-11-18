<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

/**
 * Where each site's SEO values are kept.
 *
 * @api
 */
interface SiteValuesRepositoryInterface
{
    /**
     * The site's values, or the defaults when none have been saved.
     */
    public function forSite(int $siteId): SiteValues;

    public function save(int $siteId, SiteValues $values): void;
}
