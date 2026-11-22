<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use function count;

/**
 * What the profiles list flags about a profile: a fallback list that ends at
 * a site default nobody has set, so pages can end up with nothing.
 *
 * @api
 */
final class ProfileWarnings
{
    /**
     * @param array{image: bool, description: bool} $defaults Whether the site has a default image and description.
     *
     * @return list<string> Short labels, e.g. "No image set".
     */
    public static function for(Profile $profile, array $defaults): array
    {
        $warnings = [];

        if (self::endsAtDefault($profile->chains->image) && ! $defaults['image']) {
            $warnings[] = 'No image set';
        }

        if (self::endsAtDefault($profile->chains->description) && ! $defaults['description']) {
            $warnings[] = 'No description set';
        }

        return $warnings;
    }

    /**
     * Whether the profile's pages are in the sitemap, in a word. Pages are
     * listed unless a profile leaves them out, so a profile that sets nothing
     * is included.
     */
    public static function sitemap(Profile $profile): string
    {
        return false === $profile->listing->sitemap->include ? 'Omitted' : 'Included';
    }

    private static function endsAtDefault(Chain $chain): bool
    {
        return $chain->isEmpty() || Chain::DEFAULT === ($chain->steps[count($chain->steps) - 1] ?? null);
    }
}
