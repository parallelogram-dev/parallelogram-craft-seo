<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\elements\Asset;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Profile;

/**
 * Images chosen for a profile's image list (`asset:{uid}` steps), e.g. a
 * fixed share image for every page of a section: the asset a step gives,
 * and what the profile editor shows for each.
 *
 * @internal
 */
final class ChosenImages
{
    /**
     * What the editor shows for one image, or null when it doesn't exist.
     *
     * @return array{uid: string, title: string, thumb: string|null}|null
     */
    public static function byId(int $id): ?array
    {
        $asset = self::asset(Asset::find()->id($id)->status(null)->one());

        return null === $asset ? null : self::describe($asset);
    }

    /**
     * The asset a chosen-image step gives while it still exists, or null for
     * any other step.
     */
    public static function id(string $step): ?int
    {
        return self::find($step)?->id;
    }

    /**
     * The images a profile's image list has chosen, by UID. Images that no
     * longer exist are left out, so the editor shows their steps as written.
     *
     * @return array<string, array{uid: string, title: string, thumb: string|null}>
     */
    public static function of(?Profile $profile): array
    {
        $images = [];

        foreach ($profile->chains->image->steps ?? [] as $step) {
            $asset = self::find($step);

            if (null !== $asset) {
                $image                 = self::describe($asset);
                $images[$image['uid']] = $image;
            }
        }

        return $images;
    }

    private static function asset(mixed $found): ?Asset
    {
        return $found instanceof Asset ? $found : null;
    }

    /**
     * @return array{uid: string, title: string, thumb: string|null}
     */
    private static function describe(Asset $asset): array
    {
        return [
            'uid'   => (string) $asset->uid,
            'title' => (string) $asset->title,
            'thumb' => Craft::$app->getAssets()->getThumbUrl($asset, width: 60, height: 60),
        ];
    }

    private static function find(string $step): ?Asset
    {
        $uid = Chain::assetUid($step);

        return null === $uid ? null : self::asset(Asset::find()->uid($uid)->status(null)->one());
    }
}
