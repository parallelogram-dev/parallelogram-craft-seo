<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\schema\Crumb;

/**
 * A page's own URL, its other language versions, and its breadcrumb trail
 * (from the home page to the page itself).
 *
 * @api
 */
final readonly class Links
{
    /**
     * @param list<Alternate> $alternates
     * @param list<Crumb> $crumbs
     */
    public function __construct(
        public ?string $url = null,
        public array $alternates = [],
        public array $crumbs = [],
    ) {}
}
