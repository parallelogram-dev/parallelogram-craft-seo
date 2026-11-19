<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

/**
 * One step of a page's breadcrumb trail.
 *
 * @api
 */
final readonly class Crumb
{
    public function __construct(
        public string $name,
        public string $url,
    ) {}
}
