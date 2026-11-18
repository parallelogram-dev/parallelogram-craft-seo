<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use Override;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\meta\SocialImageSourceInterface;

use function in_array;

/**
 * Turns asset ID n into https://example.test/n.jpg at 1200×630, except the
 * IDs it is told are missing.
 *
 * @internal
 */
final readonly class UrlSocialImages implements SocialImageSourceInterface
{
    /**
     * @param list<int> $missing
     */
    public function __construct(
        private array $missing = [],
    ) {}

    #[Override]
    public function image(int $assetId): ?SocialImage
    {
        return in_array($assetId, $this->missing, strict: true)
            ? null
            : new SocialImage("https://example.test/{$assetId}.jpg", 1200, 630, "Image {$assetId}");
    }
}
