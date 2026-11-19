<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use function html_entity_decode;
use function mb_strlen;
use function mb_strrpos;
use function mb_substr;
use function preg_replace;
use function strip_tags;
use function trim;

/**
 * Shortens text taken from a page's own fields to fit a meta description:
 * tags stripped, whitespace collapsed, and anything over the limit cut at
 * the last whole word with an ellipsis. The ellipsis counts towards the
 * limit.
 *
 * @api
 */
final class Excerpt
{
    public const string ELLIPSIS = '…';

    /**
     * Characters trimmed from the end of a cut, so the ellipsis doesn't
     * follow a dangling comma or dash.
     */
    private const string TRAILING = '/[\s,;:.\x{2013}\x{2014}-]+$/u';

    public static function of(string $text, int $limit): string
    {
        $plain = trim((string) preg_replace(
            '/\s+/u',
            replacement: ' ',
            subject: html_entity_decode(strip_tags($text)),
        ));

        if ($limit < 1 || mb_strlen($plain) <= $limit) {
            return $plain;
        }

        $cut   = mb_substr($plain, start: 0, length: $limit - 1);
        $space = mb_strrpos($cut, needle: ' ');
        $words = false === $space || $space < ($limit / 2) ? $cut : mb_substr($cut, start: 0, length: $space);

        return (string) preg_replace(self::TRAILING, replacement: '', subject: $words) . self::ELLIPSIS;
    }
}
