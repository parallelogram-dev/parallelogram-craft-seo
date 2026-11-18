<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * A page's resolved meta, ready to render. The links' URL is the canonical
 * URL.
 *
 * @api
 */
final readonly class Meta
{
    public function __construct(
        public string $title,
        public ?string $description,
        public string $robots,
        public Links $links,
        public OpenGraph $openGraph,
    ) {}
}
