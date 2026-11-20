<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * How a kind of tracker's ID is checked and used.
 *
 * Patterns are regular expressions without delimiters or flags, written so
 * PHP and the CP's script read them the same way, and must not contain `~`.
 *
 * @api
 */
final readonly class TrackerRules
{
    /**
     * @param string $pattern What a whole ID looks like, e.g. `G-[A-Z0-9]{4,20}`.
     * @param list<string> $extract Patterns that find the ID (their first group) in a pasted snippet.
     * @param string|null $category The consent category it waits for (`analytics` or `marketing`), or null when it needs none.
     * @param ConsentSignal|null $signal How it's told about consent instead of being held back, for sites without ParallelogramJS.
     * @param array<string, string> $idKeys DeferTracker config keys by ID prefix, `''` matching anything; `id` when none match.
     */
    public function __construct(
        public string $pattern,
        public array $extract = [],
        public ?string $category = null,
        public ?ConsentSignal $signal = null,
        public array $idKeys = [],
    ) {}
}
