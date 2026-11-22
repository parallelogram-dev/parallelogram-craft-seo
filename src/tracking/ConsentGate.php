<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function array_filter;
use function array_values;
use function htmlspecialchars;
use function implode;

use const ENT_QUOTES;

/**
 * Applies consent to vendor snippets for sites that don't load trackers
 * with ParallelogramJS:
 *
 * - Google's tags follow Consent Mode, and Tag Manager, Plausible and
 *   Fathom need no consent, so they load straight away.
 * - Every other vendor with a consent category is held in an inert
 *   `<template data-p-seo-consent="…">` until a `p-seo:consent` event grants
 *   the Consent Mode state its category needs (`analytics_storage` for
 *   `analytics`, `ad_storage` for `marketing`); {@see loader()} then copies
 *   its scripts into the page, once.
 * - Microsoft UET, Meta and TikTok are held the same way. Their snippets also
 *   set the vendor's own consent control from the consent given so far
 *   ({@see ConsentSignal}), and a listener passes later changes on, so a
 *   visitor who withdraws consent after they've loaded is honoured.
 *
 * No-JavaScript fallbacks are only kept for trackers that need no consent,
 * since the others would load without asking.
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
     * The body snippets: only those of trackers that need no consent.
     *
     * @param list<Tracker> $trackers
     */
    public static function body(array $trackers): string
    {
        $free = [];

        foreach ($trackers as $tracker) {
            if (null !== $tracker->type->rules->category) {
                continue;
            }

            $free[] = $tracker;
        }

        return VendorSnippets::body($free);
    }

    /**
     * The head snippets: Google's tags and trackers without a category as
     * usual, then every other vendor held in a template for its category
     * (with its own consent control set, when it has one), then the listener
     * and the loader they need.
     *
     * @param list<Tracker> $trackers
     */
    public static function head(array $trackers, string $nonce): string
    {
        $free    = [];
        $signals = [];
        $held    = [];

        foreach ($trackers as $tracker) {
            $category = GoogleTagSnippet::handles($tracker) ? null : $tracker->type->rules->category;
            $signal   = $tracker->type->rules->signal;

            if (null === $category) {
                $free[] = $tracker;

                continue;
            }

            $snippet = $tracker->type->headSnippet($tracker->id, nonce: '');

            if (null !== $signal) {
                $signals[$signal->value] = $signal;
                $snippet                 = $signal->patch($snippet);
            }

            $held[] = self::hold($category, $snippet);
        }

        $parts = [
            VendorSnippets::head($free, $nonce),
            ...$held,
            ConsentSignal::listener(array_values($signals), $nonce),
            [] === $held ? '' : self::loader($nonce),
        ];

        return implode("\n", array_filter($parts, static fn(string $part): bool => '' !== $part));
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
