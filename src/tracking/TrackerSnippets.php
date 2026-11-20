<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * A kind of tracker's own snippets, for sites that don't load trackers
 * with ParallelogramJS. `__ID__` is replaced by the ID and `__NONCE__` by a
 * nonce attribute ({@see SnippetTemplate}).
 *
 * @api
 */
final readonly class TrackerSnippets
{
    /**
     * @param array<string, string> $head Head snippets by ID prefix, `''` matching anything; the first match is used.
     * @param string $body What browsers without JavaScript get, at the start of the body.
     */
    public function __construct(
        public array $head = [],
        public string $body = '',
    ) {}
}
