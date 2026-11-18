<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * A page's Open Graph facts.
 *
 * @api
 */
final readonly class OpenGraph
{
    /**
     * @param string $locale The Open Graph locale, e.g. `en_AU`.
     */
    public function __construct(
        public string $type,
        public string $siteName,
        public string $locale,
        public Share $share,
    ) {}
}
