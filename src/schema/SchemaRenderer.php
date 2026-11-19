<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use JsonException;

use function json_encode;

use const JSON_HEX_AMP;
use const JSON_HEX_TAG;
use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Renders a JSON-LD graph as one `<script type="application/ld+json">`.
 * `<`, `>` and `&` are escaped as `<`, `>` and `&`, so no
 * value can close the script element, and line and paragraph separators
 * stay escaped. Nothing is rendered for an empty graph.
 *
 * @api
 */
final class SchemaRenderer
{
    public const int FLAGS =
        JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
            | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_THROW_ON_ERROR;

    /**
     * @param list<array<array-key, mixed>> $graph
     *
     * @throws JsonException When a value can't be written as JSON, e.g. an infinite number.
     */
    public static function render(array $graph): string
    {
        return [] === $graph
            ? ''
            : '<script type="application/ld+json">'
            . (string) json_encode(['@context' => 'https://schema.org', '@graph' => $graph], self::FLAGS)
            . "</script>\n";
    }
}
