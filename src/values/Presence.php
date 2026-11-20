<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function array_keys;
use function explode;
use function is_string;
use function str_contains;

/**
 * Where people find the organisation online besides the site: its social
 * profiles (JSON-LD `sameAs`) and the site's own search page.
 *
 * @api
 */
final readonly class Presence
{
    public const string SEARCH_TERM = '{search_term_string}';

    /**
     * @param list<SocialProfile> $profiles
     * @param string $searchUrl The site's search URL with {@see SEARCH_TERM} where the query goes, or blank for none.
     */
    public function __construct(
        public array $profiles = [],
        public string $searchUrl = '',
    ) {}

    /**
     * Reads profiles from rows (`profiles`) or, from data saved before
     * profiles had a network, a list or text of addresses (`sameAs`), whose
     * networks are worked out from the addresses.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            [...self::rows(Read::array($data['profiles'] ?? null)), ...self::urls($data['sameAs'] ?? null)],
            Read::string($data['searchUrl'] ?? null),
        );
    }

    /**
     * @param array<array-key, mixed> $rows
     *
     * @return list<SocialProfile>
     */
    private static function rows(array $rows): array
    {
        $profiles = [];

        foreach (array_keys($rows) as $key) {
            $profile = SocialProfile::fromArray(Read::array($rows[$key] ?? null));

            if (null !== $profile) {
                $profiles[] = $profile;
            }
        }

        return $profiles;
    }

    /**
     * @return list<SocialProfile>
     */
    private static function urls(mixed $value): array
    {
        $profiles = [];

        foreach (Read::strings(is_string($value) ? explode("\n", $value) : $value) as $url) {
            $profiles[] = new SocialProfile(SocialNetwork::detect($url), $url);
        }

        return $profiles;
    }

    /**
     * Whether the search URL says where the query goes, so a SearchAction
     * can be offered.
     */
    public function hasSearch(): bool
    {
        return str_contains($this->searchUrl, self::SEARCH_TERM);
    }

    /**
     * The profiles' addresses, for JSON-LD `sameAs`. Addresses that aren't
     * full web addresses are left out.
     *
     * @return list<string>
     */
    public function sameAs(): array
    {
        $urls = [];

        foreach ($this->profiles as $profile) {
            if (! $profile->hasValidUrl()) {
                continue;
            }

            $urls[] = $profile->url;
        }

        return $urls;
    }

    /**
     * @return array{profiles: list<array{type: string, label: string, url: string}>, searchUrl: string}
     */
    public function toArray(): array
    {
        $profiles = [];

        foreach ($this->profiles as $profile) {
            $profiles[] = $profile->toArray();
        }

        return ['profiles' => $profiles, 'searchUrl' => $this->searchUrl];
    }

    /**
     * The handle from the first X profile, such as `@ifarchitecture`, for
     * `twitter:site`, or blank without one.
     */
    public function xHandle(): string
    {
        foreach ($this->profiles as $profile) {
            $handle = $profile->xHandle();

            if ('' !== $handle) {
                return $handle;
            }
        }

        return '';
    }
}
