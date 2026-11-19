<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function htmlspecialchars;
use function implode;

use const ENT_QUOTES;

/**
 * Holds a vendor's snippet until a consent banner grants its category, for
 * sites that don't load trackers with ParallelogramJS.
 *
 * A held snippet sits in an inert `<template data-p-seo-consent="…">`, so
 * none of its scripts run. {@see loader()} copies them into the page once
 * the visitor's consent, kept in `window.pSeoConsent` from each
 * `p-seo:consent` event, grants the Consent Mode state its category needs:
 * `analytics_storage` for `analytics` and `ad_storage` for `marketing`.
 * Each template is activated once.
 *
 * A held vendor's no-JavaScript fallback is left out, since it would load
 * without asking. Google's tags follow Consent Mode instead, and Tag
 * Manager, Plausible and Fathom have no category, so they load straight
 * away.
 *
 * @internal
 */
final class ConsentGate
{
    /**
     * Activates held snippets for the consent granted so far, now, when the
     * document finishes loading, and after every later `p-seo:consent`
     * event. Scripts it adds carry the loader's own nonce.
     */
    private const string LOADER = "<script__NONCE__>(function(w,d){var m={analytics:'analytics_storage',marketing:'ad_storage'},n=d.currentScript&&d.currentScript.nonce||'';function run(){var g=w.pSeoConsent||{};Array.prototype.forEach.call(d.querySelectorAll('template[data-p-seo-consent]'),function(t){if(t.hasAttribute('data-p-seo-active')||g[m[t.getAttribute('data-p-seo-consent')]]!=='granted'){return;}t.setAttribute('data-p-seo-active','');Array.prototype.forEach.call(t.content.querySelectorAll('script'),function(o){var s=d.createElement('script');Array.prototype.forEach.call(o.attributes,function(a){s.setAttribute(a.name,a.value);});if(n){s.setAttribute('nonce',n);}s.text=o.text;d.head.appendChild(s);});});}w.addEventListener('p-seo:consent',run);if(d.readyState==='loading'){d.addEventListener('DOMContentLoaded',run);}run();})(window,document);</script>";

    /**
     * The body snippets: only those of trackers that don't wait for consent.
     *
     * @param list<Tracker> $trackers
     */
    public static function body(array $trackers): string
    {
        $free = [];

        foreach ($trackers as $tracker) {
            if (null !== $tracker->provider->category()) {
                continue;
            }

            $free[] = $tracker;
        }

        return VendorSnippets::body($free);
    }

    /**
     * The head snippets: Google's tags and trackers without a category as
     * usual, then every other vendor held in a template for its category,
     * then the loader.
     *
     * @param list<Tracker> $trackers
     */
    public static function head(array $trackers, string $nonce): string
    {
        $free = [];
        $held = [];

        foreach ($trackers as $tracker) {
            $category = GoogleTagSnippet::handles($tracker) ? null : $tracker->provider->category();

            if (null === $category) {
                $free[] = $tracker;

                continue;
            }

            $held[] = self::hold($category, snippet: VendorSnippets::headSnippet($tracker, nonce: ''));
        }

        $html = VendorSnippets::head($free, $nonce);

        if ([] === $held) {
            return $html;
        }

        return implode("\n", [...('' === $html ? [] : [$html]), ...$held, self::loader($nonce)]);
    }

    /**
     * The snippet in an inert template for its consent category.
     */
    public static function hold(string $category, string $snippet): string
    {
        return (
            '<template data-p-seo-consent="' . htmlspecialchars($category, ENT_QUOTES) . '">' . $snippet . '</template>'
        );
    }

    public static function loader(string $nonce): string
    {
        return SnippetTemplate::fill(self::LOADER, id: '', nonce: $nonce);
    }
}
