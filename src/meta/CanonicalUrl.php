<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\support\Read;

use function http_build_query;
use function preg_replace;

use const PHP_QUERY_RFC3986;

/**
 * Builds a canonical URL: the base URL without its query string, plus only
 * the allowed query parameters, in the order they are allowed.
 *
 * @api
 */
final class CanonicalUrl
{
    /**
     * @param array<array-key, mixed> $query
     * @param list<string> $allowed
     */
    public static function build(string $base, array $query, array $allowed): string
    {
        $url  = (string) preg_replace('/[?#].*$/s', replacement: '', subject: $base);
        $kept = [];

        foreach ($allowed as $name) {
            $value = Read::scalar($query[$name] ?? null);

            if ('' !== $value) {
                $kept[$name] = $value;
            }
        }

        return [] === $kept ? $url : $url . '?' . http_build_query($kept, encoding_type: PHP_QUERY_RFC3986);
    }
}
