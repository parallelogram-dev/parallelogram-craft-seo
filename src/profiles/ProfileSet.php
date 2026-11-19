<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\seo\support\Read;

use function array_filter;
use function array_keys;
use function array_map;
use function array_reduce;
use function array_values;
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
        return $this->matching($keys)[0] ?? null;
    }

    /**
     * The first index page set by the profiles for the keys, in key order,
     * or an empty string when none sets one.
     *
     * @param list<ProfileKey> $keys
     */
    public function indexPage(array $keys): string
    {
        $pages = array_filter(
            array_map(static fn(Profile $profile): string => $profile->listing->indexPage, $this->matching($keys)),
            static fn(string $page): bool => '' !== $page,
        );

        return array_values($pages)[0] ?? '';
    }

    /**
     * The profiles for the keys, in key order (most specific first). When two
     * profiles share a key, the first one counts.
     *
     * @param list<ProfileKey> $keys
     *
     * @return list<Profile>
     */
    public function matching(array $keys): array
    {
        $byKey = [];

        foreach ($this->profiles as $profile) {
            $byKey[$profile->key->tag()] ??= $profile;
        }

        $matching = [];

        foreach ($keys as $key) {
            $profile = $byKey[$key->tag()] ?? null;

            if (null !== $profile) {
                $matching[] = $profile;
            }
        }

        return $matching;
    }

    /**
     * The sitemap rules for the keys: each rule from the first profile, in
     * key order, that sets it.
     *
     * @param list<ProfileKey> $keys
     */
    public function sitemapRules(array $keys): SitemapRules
    {
        return array_reduce(
            $this->matching($keys),
            static fn(SitemapRules $rules, Profile $profile): SitemapRules => $rules->or($profile->listing->sitemap),
            new SitemapRules(),
        );
    }
}
