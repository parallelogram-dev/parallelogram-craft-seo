<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\seo\support\Read;

use function implode;
use function is_string;
use function preg_match;
use function preg_split;

/**
 * An ordered list of places to look for a value, tried in turn until one
 * gives something, e.g. `seoTitle → title` or `hero → gallery[0] → default`.
 *
 * A step is a field or attribute handle, optionally followed by a zero-based
 * index for relation fields (`gallery[1]`). The step `default` stands for the
 * site's default value, and `asset:{uid}` for one chosen asset, e.g. a fixed
 * share image for every page of a section.
 *
 * @api
 */
final readonly class Chain
{
    public const string DEFAULT = 'default';

    public const string ASSET = 'asset:';

    /**
     * @param list<string> $steps
     */
    public function __construct(
        public array $steps,
    ) {}

    /**
     * The step for one chosen asset.
     */
    public static function assetStep(string $uid): string
    {
        return self::ASSET . $uid;
    }

    /**
     * The UID a chosen-asset step names, or null for any other step.
     */
    public static function assetUid(string $step): ?string
    {
        $matches = [];

        return 1 === preg_match('/^asset:([0-9a-f-]{36})$/i', $step, $matches) ? $matches[1] ?? null : null;
    }

    /**
     * Reads a chain from project config or a form: a list of steps, or one
     * string with steps separated by arrows (`→` or `->`) or commas.
     */
    public static function from(mixed $value): self
    {
        return new self(Read::strings(is_string($value) ? preg_split('/(?:→|->|,)/u', $value) : $value));
    }

    public function isEmpty(): bool
    {
        return [] === $this->steps;
    }

    public function toString(): string
    {
        return implode(' → ', $this->steps);
    }
}
