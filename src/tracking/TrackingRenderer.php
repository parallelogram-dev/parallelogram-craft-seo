<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use JsonException;

use function array_filter;
use function htmlspecialchars;
use function implode;
use function json_encode;

use const ENT_QUOTES;
use const JSON_HEX_AMP;
use const JSON_HEX_APOS;
use const JSON_HEX_QUOT;
use const JSON_HEX_TAG;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * The tracking markup for a page: consent defaults and the vendor snippets
 * in the head, and ParallelogramJS DeferTracker blocks (or the vendors'
 * no-JavaScript fallbacks) in the body.
 *
 * Consent defaults come first in the head, before anything that loads a
 * tag. A banner updates them by dispatching
 * `new CustomEvent('p-seo:consent', { detail: { analytics_storage: 'granted' } })`
 * on `window`. Each update is merged into `window.pSeoConsent`, which
 * {@see ConsentGate} and {@see ConsentSignal} read; a banner that runs
 * before this script can set `window.pSeoConsent` itself. Google's
 * `gtag('consent', …)` calls are only sent when a Google tag is among the
 * trackers.
 *
 * @api
 */
final class TrackingRenderer
{
    public const string CONSENT_EVENT = 'p-seo:consent';

    private const int JSON_FLAGS =
        JSON_THROW_ON_ERROR
            | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT;

    /**
     * For the end of the body: a DeferTracker block per tracker with
     * ParallelogramJS, which only loads blocks inside the element it
     * observes, or the vendors' no-JavaScript fallbacks without it.
     *
     * @throws JsonException When a block's config can't be written as JSON.
     */
    public static function body(TrackingOutput $output, string $nonce = ''): string
    {
        if (! $output->useParallelogramJs) {
            return $output->hasConsent()
                ? ConsentGate::body($output->trackers)
                : VendorSnippets::body($output->trackers);
        }

        $blocks = [];

        foreach ($output->trackers as $tracker) {
            $blocks[] =
                '<script type="application/json" data-defer-tracker="'
                . htmlspecialchars($tracker->type->name, ENT_QUOTES)
                . '"'
                . self::attribute($nonce)
                . '>'
                . (string) json_encode(
                    $output->hasConsent() ? $tracker->configWithConsent() : $tracker->config(),
                    self::JSON_FLAGS,
                )
                . '</script>';
        }

        return implode("\n", $blocks);
    }

    /**
     * The consent defaults and the listener that keeps `window.pSeoConsent`
     * up to date, or nothing when consent isn't needed.
     *
     * @throws JsonException When a state can't be written as JSON.
     */
    public static function consent(TrackingOutput $output, string $nonce = ''): string
    {
        if (! $output->hasConsent()) {
            return '';
        }

        $google  = $output->hasGoogle();
        $consent = $output->consent;
        $calls   = [];

        if ($google) {
            $calls[] =
                "gtag('consent','default',"
                . (string) json_encode(
                    $consent->states + ['wait_for_update' => $consent->waitForUpdate],
                    self::JSON_FLAGS,
                )
                . ');';

            foreach ($consent->regions as $region) {
                $calls[] =
                    "gtag('consent','default',"
                    . (string) json_encode($region->states + ['region' => $region->regions], self::JSON_FLAGS)
                    . ');';
            }

            $calls[] = "if(window.pSeoConsent&&typeof window.pSeoConsent==='object'){gtag('consent','update',window.pSeoConsent);}";
        }

        return (
            '<script'
                . self::attribute($nonce)
                . '>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
                . implode('', $calls)
                . "window.addEventListener('"
                . self::CONSENT_EVENT
                . "',function(e){if(e.detail&&typeof e.detail==='object'){window.pSeoConsent=Object.assign({},window.pSeoConsent,e.detail);"
                . ($google ? "gtag('consent','update',e.detail);" : '')
                . '}});</script>'
        );
    }

    /**
     * For the head: consent defaults first, then, without ParallelogramJS,
     * each vendor's snippet.
     *
     * @throws JsonException When a consent state can't be written as JSON.
     */
    public static function head(TrackingOutput $output, string $nonce = ''): string
    {
        $parts = [self::consent($output, $nonce)];

        if (! $output->useParallelogramJs) {
            $parts[] = $output->hasConsent()
                ? ConsentGate::head($output->trackers, $nonce)
                : VendorSnippets::head($output->trackers, $nonce);
        }

        return implode("\n", array_filter($parts, static fn(string $part): bool => '' !== $part));
    }

    private static function attribute(string $nonce): string
    {
        return '' === $nonce ? '' : ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES) . '"';
    }
}
