<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use function preg_match;

/**
 * One step of a fallback chain: a handle (dots reach into related values,
 * e.g. `section.name`) and, for relation fields, which related item to use.
 * `indexed` says whether the step named that item, as in `gallery[0]`,
 * rather than leaving it to the default.
 *
 * @api
 */
final readonly class Step
{
    public function __construct(
        public string $handle,
        public int $index = 0,
        public bool $indexed = false,
    ) {}

    /**
     * Null when the text isn't a step, e.g. `gallery[x]`.
     */
    public static function parse(string $step): ?self
    {
        $matches = [];

        if (
            1 !== preg_match('/^([A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)*)(?:\[(\d+)\])?$/', $step, $matches)
        ) {
            return null;
        }

        return new self($matches[1] ?? '', (int) ($matches[2] ?? 0), indexed: '' !== ($matches[2] ?? ''));
    }
}
