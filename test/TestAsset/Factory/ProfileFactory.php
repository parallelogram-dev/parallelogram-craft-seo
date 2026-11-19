<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Factory;

use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;

/**
 * Builds profiles for tests.
 *
 * @internal
 */
final class ProfileFactory
{
    /**
     * An entry-type profile with the given chains.
     *
     * @param list<string> $title
     * @param list<string> $description
     * @param list<string> $image
     */
    public static function chains(
        array $title,
        array $description = [Chain::DEFAULT],
        array $image = [Chain::DEFAULT],
    ): Profile {
        return self::make(chains: new Chains(new Chain($title), new Chain($description), new Chain($image)));
    }

    /**
     * A profile for the key that only sets where its pages are listed.
     */
    public static function listing(ProfileKey $key, Listing $listing, string $uid = 'profile-1'): Profile
    {
        return new Profile($uid, $key, listing: $listing);
    }

    public static function make(
        string $uid = 'profile-1',
        ?ProfileKey $key = null,
        Chains $chains = new Chains(),
    ): Profile {
        return new Profile($uid, $key ?? new ProfileKey(ProfileTarget::EntryType, 'type-1'), $chains);
    }
}
