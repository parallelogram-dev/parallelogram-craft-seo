<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use parallelogram\seo\meta\FieldReaderInterface;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\support\Read;

use function array_shift;
use function explode;
use function is_array;
use function preg_match;
use function preg_replace;
use function trim;

/**
 * Reads the properties a profile's schema mapping names from an element.
 * Each property's chain is tried step by step; a step in quotes is a fixed
 * value, and `default` gives nothing (there is no site default for a schema
 * property). Dotted paths build nested objects, typed where the type is
 * known (`offers.price` makes an `Offer`). Properties whose chain gives
 * nothing are left out.
 *
 * @api
 */
final readonly class EntityResolver
{
    public function __construct(
        private FieldReaderInterface $fields,
    ) {}

    private static function literal(string $step): ?string
    {
        $matches = [];

        return 1 === preg_match('/^(["\'])(.*)\1$/su', $step, $matches) ? $matches[2] ?? '' : null;
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<string> $keys
     *
     * @return array<array-key, mixed>
     */
    private static function placed(array $node, array $keys, string $value): array
    {
        $key = array_shift($keys);

        if (null === $key) {
            return $node;
        }

        if ([] === $keys) {
            $node[$key] = $value;

            return $node;
        }

        $node[$key] = self::placed(
            is_array($node[$key] ?? null) ? $node[$key] : SchemaTypes::nested($key),
            $keys,
            $value,
        );

        return $node;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function properties(SchemaMapping $mapping): array
    {
        $properties = [];

        foreach ($mapping->properties as $path => $chain) {
            $value = $this->value($chain);

            if (null !== $value) {
                $properties = self::placed(
                    $properties,
                    Read::strings(explode('.', $path)),
                    SchemaTypes::value($path, $value),
                );
            }
        }

        return $properties;
    }

    private function value(Chain $chain): ?string
    {
        foreach ($chain->steps as $step) {
            $text = trim((string) preg_replace(
                '/\s+/u',
                replacement: ' ',
                subject: self::literal($step) ?? (Chain::DEFAULT === $step ? null : $this->fields->text($step)) ?? '',
            ));

            if ('' !== $text) {
                return $text;
            }
        }

        return null;
    }
}
