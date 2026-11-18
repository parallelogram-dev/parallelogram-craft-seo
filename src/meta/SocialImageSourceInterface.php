<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Turns an asset into a 1200×630 sharing image.
 *
 * @api
 */
interface SocialImageSourceInterface
{
    /**
     * Null when the asset is gone or can't be made into an image.
     */
    public function image(int $assetId): ?SocialImage;
}
