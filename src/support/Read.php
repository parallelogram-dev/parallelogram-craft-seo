<?php

declare(strict_types=1);

namespace parallelogram\seo\support;

use function array_keys;
use function is_array;
use function is_int;
use function is_numeric;
use function is_scalar;
use function is_string;
use function trim;

/**
 * Typed reads from loosely typed input: project config, form posts, JSON
 * and database rows.
 *
 * @internal
 */
final class Read
{
    /**
     * @return array<array-key, mixed>
     */
    public static function array(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * An integer, or a string of digits, as an integer; otherwise null.
     */
    public static function int(mixed $value): ?int
    {
        return is_int($value) || (is_string($value) && is_numeric($value)) ? (int) $value : null;
    }

    /**
     * Strings keyed by string, skipping anything else and empty values.
     *
     * @return array<string, string>
     */
    public static function map(mixed $value): array
    {
        $map    = [];
        $source = self::array($value);

        foreach (array_keys($source) as $key) {
            $text = self::string($source[$key] ?? null);

            if (! is_string($key) || '' === $text) {
                continue;
            }

            $map[$key] = $text;
        }

        return $map;
    }

    /**
     * A scalar as text; anything else as an empty string.
     */
    public static function scalar(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    public static function string(mixed $value, string $default = ''): string
    {
        return is_string($value) ? $value : $default;
    }

    /**
     * The strings in a list, trimmed, without empty ones.
     *
     * @return list<string>
     */
    public static function strings(mixed $value): array
    {
        $strings = [];
        $source  = self::array($value);

        foreach (array_keys($source) as $key) {
            $text = trim(self::string($source[$key] ?? null));

            if ('' === $text) {
                continue;
            }

            $strings[] = $text;
        }

        return $strings;
    }
}
