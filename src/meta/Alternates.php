<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use function array_filter;
use function array_map;
use function array_values;
use function count;

/**
 * The hreflang links for a page: one per site it is live in, and none at
 * all when that is only one site.
 *
 * @api
 */
final class Alternates
{
    /**
     * Every live version, plus an `x-default` link to the primary site's
     * version (or the first, when it isn't live in the primary site).
     *
     * @param list<SiteVersion> $versions
     *
     * @return list<Alternate>
     */
    public static function withDefault(array $versions): array
    {
        $links = self::withoutDefault($versions);

        if ([] === $links) {
            return [];
        }

        $primary = array_values(array_filter(
            self::live($versions),
            static fn(SiteVersion $version): bool => $version->primary,
        ));

        return [...$links, new Alternate(Alternate::X_DEFAULT, $primary[0]->url ?? $links[0]->url)];
    }

    /**
     * @param list<SiteVersion> $versions
     *
     * @return list<Alternate>
     */
    public static function withoutDefault(array $versions): array
    {
        $live = self::live($versions);

        return (
            count($live) < 2
                ? []
                : array_map(static fn(SiteVersion $version): Alternate => Alternate::forLanguage(
                    $version->language,
                    (string) $version->url,
                ), $live)
        );
    }

    /**
     * @param list<SiteVersion> $versions
     *
     * @return list<SiteVersion>
     */
    private static function live(array $versions): array
    {
        return array_values(array_filter(
            $versions,
            static fn(SiteVersion $version): bool => null !== $version->url && '' !== $version->url,
        ));
    }
}
