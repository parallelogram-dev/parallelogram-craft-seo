<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\seo\support\Read;

use function array_keys;
use function explode;
use function implode;
use function is_string;
use function strpos;
use function substr;
use function trim;

/**
 * A profile's schema.org type for the page's main entity, and where its
 * properties come from: each property path (`offers.price`) maps to a
 * fallback chain. A chain step in quotes is a fixed value (`"AUD"`).
 *
 * @api
 */
final readonly class SchemaMapping
{
    /**
     * @param array<string, Chain> $properties Chains by property path, e.g. `offers.price`.
     */
    public function __construct(
        public string $type,
        public array $properties = [],
    ) {}

    /**
     * Reads a mapping from project config or a form. Null without a type.
     *
     * @param mixed $properties Steps by property path, or text with one `path: chain` per line.
     */
    public static function from(string $type, mixed $properties): ?self
    {
        $type = trim($type);

        return '' === $type ? null : new self($type, self::properties($properties));
    }

    /**
     * @return array<string, string>
     */
    private static function lines(string $text): array
    {
        $pairs = [];

        foreach (explode("\n", $text) as $line) {
            $colon = strpos($line, needle: ':');

            if (false === $colon) {
                continue;
            }

            $pairs[trim(substr($line, offset: 0, length: $colon))] = substr($line, $colon + 1);
        }

        return $pairs;
    }

    /**
     * @return array<string, Chain>
     */
    private static function properties(mixed $value): array
    {
        $chains = [];
        $source = is_string($value) ? self::lines($value) : Read::array($value);

        foreach (array_keys($source) as $path) {
            $chain = Chain::from($source[$path] ?? null);

            if (! is_string($path) || '' === trim($path) || $chain->isEmpty()) {
                continue;
            }

            $chains[trim($path)] = $chain;
        }

        return $chains;
    }

    /**
     * @return array<string, list<string>>
     */
    public function toConfig(): array
    {
        $config = [];

        foreach ($this->properties as $path => $chain) {
            $config[$path] = $chain->steps;
        }

        return $config;
    }

    /**
     * The properties as text, one `path: chain` per line, for the profile
     * form.
     */
    public function toLines(): string
    {
        $lines = [];

        foreach ($this->properties as $path => $chain) {
            $lines[] = "{$path}: {$chain->toString()}";
        }

        return implode("\n", $lines);
    }
}
