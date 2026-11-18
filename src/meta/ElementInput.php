<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\profiles\Profile;
use parallelogram\seo\values\SiteValues;

/**
 * What the resolver needs to know about one element (or a page without one).
 *
 * @api
 */
final readonly class ElementInput
{
    public function __construct(
        public SiteValues $site,
        public ElementSource $source = new ElementSource(),
        public ?Profile $profile = null,
        public OverrideValues $overrides = new OverrideValues(),
    ) {}
}
