<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use function array_key_last;

/**
 * What the profiles list flags about a profile: a fallback list that ends at
 * a site default nobody has set, so pages can end up with nothing.
 *
 * @api
 */
final class ProfileWarnings
{
    /**
     * @return list<string> Plain sentences, e.g. "Default image not set".
     */
    public static function for(Profile $profile, bool $defaultImageSet, bool $defaultDescriptionSet): array
    {
        $warnings = [];

        if (self::endsAtDefault($profile->chains->image) && ! $defaultImageSet) {
            $warnings[] = 'Default image not set';
        }

        if (self::endsAtDefault($profile->chains->description) && ! $defaultDescriptionSet) {
            $warnings[] = 'Default description not set';
        }

        return $warnings;
    }

    /**
     * How the profile lists its pages in the sitemap, in words.
     */
    public static function sitemap(Profile $profile): string
    {
        return match ($profile->listing->sitemap->include) {
            true    => 'Listed',
            false   => 'Left out',
            default => 'Same as the entry type',
        };
    }

    private static function endsAtDefault(Chain $chain): bool
    {
        return $chain->isEmpty() || Chain::DEFAULT === $chain->steps[array_key_last($chain->steps)];
    }
}
