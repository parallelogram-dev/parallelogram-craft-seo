<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use Closure;
use Override;

/**
 * Site values for rendering pages: a site whose SEO site name is blank is
 * named after the site itself, so titles, descriptions, `og:site_name` and
 * the home breadcrumb never end with a dangling separator on a site that
 * hasn't been set up yet. Saving passes the values through unchanged.
 *
 * @internal
 */
final readonly class SiteNameFallback implements SiteValuesRepositoryInterface
{
    /**
     * @param Closure(int): string $siteName The site's own name, by site ID.
     */
    public function __construct(
        private SiteValuesRepositoryInterface $values,
        private Closure $siteName,
    ) {}

    #[Override]
    public function forSite(int $siteId): SiteValues
    {
        $values = $this->values->forSite($siteId);

        if ('' !== $values->siteName) {
            return $values;
        }

        return new SiteValues(
            ($this->siteName)($siteId),
            $values->defaults,
            $values->patterns,
            $values->identity,
            $values->tracking,
        );
    }

    #[Override]
    public function save(int $siteId, SiteValues $values): void
    {
        $this->values->save($siteId, $values);
    }
}
