<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\elements\Asset;
use craft\helpers\ArrayHelper;
use Override;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\meta\SocialImageSourceInterface;
use parallelogram\seo\support\Read;
use Throwable;
use yii\base\InvalidConfigException;

use function in_array;
use function is_object;
use function strtolower;
use function trim;

/**
 * Makes sharing images. When Parallelogram Images is installed and has the
 * social size set, its variant is used; otherwise a 1200×630 Craft
 * transform. Both crop around the asset's focal point.
 *
 * The image's alt text is the asset's own alt text, or, when that's empty,
 * the value of the field the `imageAltField` setting names.
 *
 * @internal
 */
final readonly class SocialImages implements SocialImageSourceInterface
{
    public const array TRANSFORM = ['width' => 1200, 'height' => 630, 'mode' => 'crop'];

    public function __construct(
        private string $sizeSet,
        private string $altField = '',
    ) {}

    /**
     * An image asset social networks can show: not an SVG, which they reject,
     * and not a GIF. A GIF is usually animated, and cropping one makes Imagick
     * open every frame at once, which can take gigabytes of memory in the
     * middle of a page render. The chain goes on to its next image instead.
     */
    private static function imageAsset(mixed $value): ?Asset
    {
        return $value instanceof Asset
        && Asset::KIND_IMAGE === $value->kind
        && ! in_array(strtolower($value->getExtension()), ['svg', 'gif'], strict: true)
            ? $value
            : null;
    }

    private static function object(mixed $value): ?object
    {
        return is_object($value) ? $value : null;
    }

    /**
     * @throws InvalidConfigException When the transform can't be made.
     */
    #[Override]
    public function image(int $assetId): ?SocialImage
    {
        $asset = self::imageAsset(Asset::find()->id($assetId)->one());

        return null === $asset ? null : $this->variant($asset) ?? $this->transformed($asset);
    }

    /**
     * The asset's alt text, or the alt field's value when it has none.
     */
    private function alt(Asset $asset): ?string
    {
        $alt = trim((string) $asset->alt);

        if (
            '' === $alt
            && '' !== $this->altField
            && null !== $asset->getFieldLayout()?->getFieldByHandle($this->altField)
        ) {
            $alt = trim(Read::string(ArrayHelper::getValue($asset, key: $this->altField)));
        }

        return '' === $alt ? null : $alt;
    }

    /**
     * @throws InvalidConfigException
     */
    private function transformed(Asset $asset): ?SocialImage
    {
        $url = $asset->getUrl(self::TRANSFORM, immediately: true);

        return null === $url
            ? null
            : new SocialImage(
                $url,
                $asset->getWidth(self::TRANSFORM),
                $asset->getHeight(self::TRANSFORM),
                $this->alt($asset),
            );
    }

    /**
     * The Parallelogram Images variant, or null when that plugin isn't
     * installed or has no such size set.
     */
    private function variant(Asset $asset): ?SocialImage
    {
        if (! $asset->hasMethod('variants')) {
            return null;
        }

        try {
            $sources = self::object($asset->__call('variants', [$this->sizeSet])) ?? [];
        } catch (Throwable) {
            return null;
        }

        $url = Read::string(ArrayHelper::getValue($sources, key: 'fallback.url'));

        return '' === $url
            ? null
            : new SocialImage(
                $url,
                Read::int(ArrayHelper::getValue($sources, key: 'size.width')),
                Read::int(ArrayHelper::getValue($sources, key: 'size.height')),
                $this->alt($asset),
            );
    }
}
