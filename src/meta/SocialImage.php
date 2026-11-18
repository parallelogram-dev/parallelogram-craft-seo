<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * The image shown when a page is shared.
 *
 * @api
 */
final readonly class SocialImage
{
    public function __construct(
        public string $url,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $alt = null,
    ) {}
}
