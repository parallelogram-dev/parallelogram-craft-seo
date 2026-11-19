<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

/**
 * What a site falls back to when a profile's chain reaches `default`.
 *
 * @api
 */
final readonly class Defaults
{
    public function __construct(
        public string $description = '',
        public ?int $imageId = null,
    ) {}
}
