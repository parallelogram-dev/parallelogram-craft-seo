<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use InvalidArgumentException;

use function implode;
use function in_array;
use function is_int;
use function is_string;

/**
 * Values a template sets with `seo.set(...)` before calling `seo()`. They
 * win over everything else and are used exactly as given: patterns aren't
 * applied to them.
 *
 * @api
 */
final class TemplateOverrides
{
    public const array KEYS = [
        'canonical',
        'description',
        'image',
        'ogDescription',
        'ogTitle',
        'ogType',
        'robots',
        'title',
    ];

    /**
     * @var array<string, int|string>
     */
    private array $values = [];

    /**
     * The image as an asset ID or an absolute URL, or null when unset.
     */
    public function image(): int|string|null
    {
        return $this->values['image'] ?? null;
    }

    /**
     * Sets a value, or clears it when given null or an empty string.
     *
     * @throws InvalidArgumentException When the key isn't one of {@see KEYS}, or an image isn't an asset ID or URL.
     */
    public function set(string $key, int|string|null $value): void
    {
        if (! in_array($key, self::KEYS, strict: true)) {
            throw new InvalidArgumentException(
                "seo.set() doesn't know “{$key}”. Use one of: " . implode(', ', self::KEYS) . '.',
            );
        }

        if (null === $value || '' === $value) {
            unset($this->values[$key]);

            return;
        }

        if (is_int($value) && 'image' !== $key) {
            throw new InvalidArgumentException("seo.set('{$key}') needs text.");
        }

        $this->values[$key] = $value;
    }

    public function text(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        return is_string($value) ? $value : null;
    }
}
