<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * An element's version in one site: the site's language, the element's URL
 * there (null when it isn't live there), and whether it's the primary site.
 *
 * @api
 */
final readonly class SiteVersion
{
    public function __construct(
        public string $language,
        public ?string $url,
        public bool $primary = false,
    ) {}
}
