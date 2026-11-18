<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * What a page shows when it is shared: Open Graph and Twitter card title,
 * description and image.
 *
 * @api
 */
final readonly class Share
{
    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?SocialImage $image = null,
    ) {}
}
