<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

/**
 * What needs fixing in a site's social profiles: addresses that aren't full
 * web addresses, which stop a save, and addresses on a different network
 * than the one chosen, which only get a note.
 *
 * @api
 */
final readonly class ProfileChecks
{
    /**
     * @param list<SocialProfile> $profiles
     */
    public function __construct(
        public array $profiles,
    ) {}

    /**
     * Profile addresses that aren't full web addresses.
     *
     * @return list<string>
     */
    public function invalidUrls(): array
    {
        $invalid = [];

        foreach ($this->profiles as $profile) {
            if ($profile->hasValidUrl()) {
                continue;
            }

            $invalid[] = $profile->url;
        }

        return $invalid;
    }

    /**
     * Notes for profiles whose address is on a different network than the
     * one chosen, e.g. "The Instagram profile's address looks like
     * Facebook's."
     *
     * @return list<string>
     */
    public function mismatchNotes(): array
    {
        $notes = [];

        foreach ($this->profiles as $profile) {
            if (! $profile->isMismatched()) {
                continue;
            }

            $detected = SocialNetwork::detect($profile->url);
            $notes[]  = SocialNetwork::Other === $detected
                ? "The {$profile->network->label()} profile’s address isn’t on {$profile->network->label()}."
                : "The {$profile->network->label()} profile’s address looks like {$detected->label()}’s.";
        }

        return $notes;
    }
}
