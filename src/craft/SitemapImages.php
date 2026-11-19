<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\elements\Asset;
use parallelogram\seo\meta\ChainResolver;
use parallelogram\seo\meta\OverrideSourceInterface;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\ProfileSet;
use yii\base\InvalidConfigException;

/**
 * A sitemap page's image: the SEO field's image, else the first image the
 * profile's image chain gives, not counting the site default (which would
 * otherwise be listed against every page). The original file's URL is used,
 * so it's found in the sitemap as editors uploaded it.
 *
 * @internal
 */
final readonly class SitemapImages
{
    public function __construct(
        private ProfileSet $profiles,
        private OverrideSourceInterface $overrides,
    ) {}

    private static function asset(mixed $found): ?Asset
    {
        return $found instanceof Asset ? $found : null;
    }

    /**
     * @return list<string> Image URLs.
     *
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function of(ElementInterface $element): array
    {
        $chain   = $this->profiles->first(ProfileKeys::for($element))?->chains->image ?? new Chain([]);
        $imageId = $this->overrides->overridesFor($element)->imageId
            ?? ChainResolver::assetId($chain, new ElementFieldReader($element), default: null);
        $url = null === $imageId
            ? null
            : self::asset(Asset::find()->id($imageId)->kind(Asset::KIND_IMAGE)->one())?->getUrl();

        return null === $url ? [] : [$url];
    }
}
