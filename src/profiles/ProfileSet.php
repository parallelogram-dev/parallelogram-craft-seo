<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\seo\support\Read;

use function array_keys;
use function is_string;

/**
 * Every profile, as read from project config.
 *
 * @api
 */
final readonly class ProfileSet
{
    /**
     * @param list<Profile> $profiles
     */
    public function __construct(
        public array $profiles = [],
    ) {}

    /**
     * @param mixed $config The project config entries, keyed by profile UID.
     */
    public static function fromConfig(mixed $config): self
    {
        $profiles = [];
        $entries  = Read::array($config);

        foreach (array_keys($entries) as $uid) {
            $profile = is_string($uid) ? Profile::fromConfig($uid, Read::array($entries[$uid] ?? null)) : null;

            if (null !== $profile) {
                $profiles[] = $profile;
            }
        }

        return new self($profiles);
    }

    public function byUid(string $uid): ?Profile
    {
        foreach ($this->profiles as $profile) {
            if ($uid === $profile->uid) {
                return $profile;
            }
        }

        return null;
    }

    /**
     * The profile for the first key that has one, so a section's profile
     * wins over its entry type's when the section's key comes first.
     *
     * @param list<ProfileKey> $keys
     */
    public function first(array $keys): ?Profile
    {
        foreach ($keys as $key) {
            foreach ($this->profiles as $profile) {
                if ($key->target === $profile->key->target && $key->uid === $profile->key->uid) {
                    return $profile;
                }
            }
        }

        return null;
    }
}
