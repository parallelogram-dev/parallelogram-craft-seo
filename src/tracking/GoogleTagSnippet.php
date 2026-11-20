<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function implode;
use function in_array;

/**
 * Google's gtag.js snippet, loaded once and configured for every GA4 and
 * Google Ads tag on the site.
 *
 * @internal
 */
final class GoogleTagSnippet
{
    private const string LOADER = '<script__NONCE__ async src="https://www.googletagmanager.com/gtag/js?id=__ID__"></script>';

    private const string SETUP = "<script__NONCE__>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());";

    public static function handles(Tracker $tracker): bool
    {
        return in_array($tracker->type->name, [Provider::Ga4->value, Provider::GoogleAds->value], strict: true);
    }

    /**
     * The loader and configuration, or nothing without GA4 or Google Ads.
     *
     * @param list<Tracker> $trackers GA4 and Google Ads trackers.
     */
    public static function render(array $trackers, string $nonce): string
    {
        $first = $trackers[0] ?? null;

        if (null === $first) {
            return '';
        }

        $configs = [];

        foreach ($trackers as $tracker) {
            $configs[] = "gtag('config','{$tracker->id}');";
        }

        return SnippetTemplate::fill(
            self::LOADER . self::SETUP . implode('', $configs) . '</script>',
            $first->id,
            $nonce,
        );
    }
}
