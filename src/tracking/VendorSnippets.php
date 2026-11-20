<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function implode;

/**
 * Each vendor's own snippet, for sites that don't load trackers with
 * ParallelogramJS. They load the same scripts as the ParallelogramJS
 * adapters, straight away rather than after the first interaction. The
 * snippets themselves belong to each tracker's type ({@see TrackerSnippets}).
 *
 * When consent is required, {@see ConsentGate} decides which load and how.
 *
 * @internal
 */
final class VendorSnippets
{
    /**
     * The body snippets for the given trackers.
     *
     * @param list<Tracker> $trackers
     */
    public static function body(array $trackers): string
    {
        $html = [];

        foreach ($trackers as $tracker) {
            if ('' === $tracker->type->snippets->body) {
                continue;
            }

            $html[] = SnippetTemplate::fill($tracker->type->snippets->body, $tracker->id, nonce: '');
        }

        return implode("\n", $html);
    }

    /**
     * The head snippets for the given trackers, with Google's gtag.js loader
     * first.
     *
     * @param list<Tracker> $trackers
     */
    public static function head(array $trackers, string $nonce): string
    {
        $google = [];
        $html   = [];

        foreach ($trackers as $tracker) {
            if (GoogleTagSnippet::handles($tracker)) {
                $google[] = $tracker;

                continue;
            }

            $snippet = $tracker->type->headSnippet($tracker->id, $nonce);

            if ('' === $snippet) {
                continue;
            }

            $html[] = $snippet;
        }

        $gtag = GoogleTagSnippet::render($google, $nonce);

        return implode("\n", '' === $gtag ? $html : [$gtag, ...$html]);
    }
}
