<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use function array_slice;
use function html_entity_decode;
use function implode;
use function mb_strlen;
use function preg_replace;
use function preg_split;
use function trim;

use const ENT_HTML5;
use const ENT_QUOTES;

/**
 * The prose in a page's text, for its description: markup is read paragraph
 * by paragraph, and short pieces such as headings and labels before the
 * first real paragraph are left out, so a page built from blocks is
 * described by its text rather than its first heading. When nothing is long
 * enough to count as a paragraph, every piece is kept.
 *
 * @api
 */
final class Prose
{
    /**
     * Characters a piece of text needs to count as a paragraph rather than a
     * heading or label.
     */
    public const int PARAGRAPH = 50;

    /**
     * Tags that start or end a block of text. A line break (`<br>`) isn't one:
     * it stays within its paragraph, read as a space.
     */
    private const string BLOCK_TAGS = '/<\s*\/?\s*(?:p|h[1-6]|li|ul|ol|div|blockquote|tr|td|th|figcaption|section|article|header|footer)\b[^>]*>/i';

    /**
     * The prose of some markup.
     */
    public static function of(string $html): string
    {
        return self::passage(self::paragraphs($html)) ?? '';
    }

    /**
     * Markup split at block tags into plain, non-empty pieces.
     *
     * @return list<string>
     */
    public static function paragraphs(string $html): array
    {
        $pieces = [];

        foreach ((array) preg_split(self::BLOCK_TAGS, $html) as $part) {
            $text = self::stripped((string) $part);

            if ('' === $text) {
                continue;
            }

            $pieces[] = $text;
        }

        return $pieces;
    }

    /**
     * The pieces from the first real paragraph on, joined: headings and
     * labels before it are left out, while short pieces after it (the items
     * of a list it introduces, say) are kept. With no real paragraph, every
     * piece; null when there are none.
     *
     * @param list<string> $pieces
     */
    public static function passage(array $pieces): ?string
    {
        if ([] === $pieces) {
            return null;
        }

        foreach ($pieces as $index => $piece) {
            if (mb_strlen($piece) >= self::PARAGRAPH) {
                return implode(' ', array_slice($pieces, $index));
            }
        }

        return implode(' ', $pieces);
    }

    /**
     * Markup removed, entities decoded and whitespace collapsed.
     */
    public static function stripped(string $html): string
    {
        $text = html_entity_decode(
            (string) preg_replace('/<[^>]*>/', replacement: ' ', subject: $html),
            ENT_QUOTES | ENT_HTML5,
            encoding: 'UTF-8',
        );

        return trim((string) preg_replace('/\s+/u', replacement: ' ', subject: $text));
    }
}
