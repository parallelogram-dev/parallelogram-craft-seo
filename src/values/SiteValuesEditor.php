<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\craftkit\cache\InvalidatorInterface;
use parallelogram\craftkit\cache\Tag;

/**
 * Saves a site's SEO values and purges everything cached for that site,
 * since the site name, defaults and patterns appear on every page.
 *
 * @api
 */
final readonly class SiteValuesEditor
{
    public function __construct(
        private SiteValuesRepositoryInterface $repository,
        private InvalidatorInterface $invalidator,
    ) {}

    public function save(int $siteId, SiteValues $values): void
    {
        $this->repository->save($siteId, $values);
        $this->invalidator->invalidate([Tag::site($siteId)]);
    }
}
