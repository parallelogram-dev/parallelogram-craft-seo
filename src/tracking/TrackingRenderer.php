<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use JsonException;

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
 * The tracking markup for a page: Consent Mode defaults and the vendor
 * snippets in the head, and ParallelogramJS DeferTracker blocks (or the
 * vendors' no-JavaScript fallbacks) in the body.
 *
 * Consent defaults come first in the head, before anything that loads a tag.
 * A banner updates them by dispatching
 * `new CustomEvent('p-seo:consent', { detail: { analytics_storage: 'granted' } })`
 * on `window`. Each update is also merged into `window.pSeoConsent`, which
 * {@see ConsentGate} reads to release held vendor snippets; a banner that
 * runs before this script can set `window.pSeoConsent` itself.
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
    public static function body(Tracking $tracking, string $nonce = ''): string
    {
        if (! $tracking->useParallelogramJs) {
            return $tracking->consent->enabled
                ? ConsentGate::body($tracking->trackers())
                : VendorSnippets::body($tracking->trackers());
        }

        $blocks = [];

        foreach ($tracking->trackers() as $tracker) {
            $blocks[] =
                '<script type="application/json" data-defer-tracker="'
                . $tracker->provider->value
                . '"'
                . self::attribute($nonce)
                . '>'
                . (string) json_encode(
                    $tracking->consent->enabled ? $tracker->configWithConsent() : $tracker->config(),
                    self::JSON_FLAGS,
                )
                . '</script>';
        }

        return implode("\n", $blocks);
    }

    /**
     * Consent Mode defaults and the listener that updates them, or nothing
     * when Consent Mode is off.
     *
     * @throws JsonException When a state can't be written as JSON.
     */
    public static function consent(Consent $consent, string $nonce = ''): string
    {
        if (! $consent->enabled) {
            return '';
        }

        $calls = [
            "gtag('consent','default',"
                . (string) json_encode(
                    $consent->states + ['wait_for_update' => $consent->waitForUpdate],
                    self::JSON_FLAGS,
                )
                . ');',
        ];

        foreach ($consent->regions as $region) {
            $calls[] =
                "gtag('consent','default',"
                . (string) json_encode($region->states + ['region' => $region->regions], self::JSON_FLAGS)
                . ');';
        }

        return (
            '<script'
                . self::attribute($nonce)
                . '>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
                . implode('', $calls)
                . "if(window.pSeoConsent&&typeof window.pSeoConsent==='object'){gtag('consent','update',window.pSeoConsent);}"
                . "window.addEventListener('"
                . self::CONSENT_EVENT
                . "',function(e){if(e.detail&&typeof e.detail==='object'){window.pSeoConsent=Object.assign({},window.pSeoConsent,e.detail);gtag('consent','update',e.detail);}});</script>"
        );
    }

    /**
     * For the head: Consent Mode defaults first, then, without
     * ParallelogramJS, each vendor's snippet.
     *
     * @throws JsonException When a consent state can't be written as JSON.
     */
    public static function head(Tracking $tracking, string $nonce = ''): string
    {
        $parts = [self::consent($tracking->consent, $nonce)];

        if (! $tracking->useParallelogramJs) {
            $parts[] = $tracking->consent->enabled
                ? ConsentGate::head($tracking->trackers(), $nonce)
                : VendorSnippets::head($tracking->trackers(), $nonce);
        }

        $html = [];

        foreach ($parts as $part) {
            if ('' === $part) {
                continue;
            }

            $html[] = $part;
        }

        return implode("\n", $html);
    }

    private static function attribute(string $nonce): string
    {
        return '' === $nonce ? '' : ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES) . '"';
    }
}
