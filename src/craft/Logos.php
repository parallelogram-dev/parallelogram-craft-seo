<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\elements\Asset;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\seo\meta\SocialImage;
use yii\base\InvalidConfigException;

/**
 * The organisation's logo for JSON-LD, at its own size and uncropped. It's
 * held in the data cache with the asset's tag, so it costs a query only
 * when the logo changes, not on every page.
 *
 * @internal
 */
final readonly class Logos
{
    public function __construct(
        private TaggedCache $cache,
    ) {}

    private static function asset(mixed $found): ?Asset
    {
        return $found instanceof Asset ? $found : null;
    }

    /**
     * @throws InvalidConfigException When the logo's URL can't be made.
     */
    private static function find(int $assetId): ?SocialImage
    {
        $asset = self::asset(Asset::find()->id($assetId)->kind(Asset::KIND_IMAGE)->one());
        $url   = $asset?->getUrl();

        return null === $asset || null === $url
            ? null
            : new SocialImage($url, $asset->getWidth(), $asset->getHeight(), $asset->alt);
    }

    /**
     * Null when the asset is gone, isn't an image or has no URL.
     *
     * @throws InvalidConfigException When the logo's URL can't be made.
     */
    public function logo(int $assetId): ?SocialImage
    {
        return $this->cache->remember(
            "logo:{$assetId}:" . UrlScope::key(),
            /**
             * @throws InvalidConfigException
             */
            static fn(): ?SocialImage => self::find($assetId),
        );
    }
}
