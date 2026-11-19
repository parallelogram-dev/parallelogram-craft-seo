<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use parallelogram\seo\support\Read;

use function html_entity_decode;
use function implode;
use function is_string;
use function preg_replace;
use function trim;

use const ENT_HTML5;
use const ENT_QUOTES;

/**
 * Plain text from markup and from elements. An element reads as its title;
 * one without a title, such as a Matrix block, reads as the text of its own
 * fields, the way SEOmatic summarised them.
 *
 * @internal
 */
final class ElementText
{
    /**
     * The field text of every element in a list, joined: the blocks of a
     * Matrix field read as one passage.
     *
     * @param list<ElementInterface> $elements
     */
    public static function joined(array $elements): ?string
    {
        $texts = [];

        foreach ($elements as $element) {
            $text = self::fields($element);

            if (null === $text) {
                continue;
            }

            $texts[] = $text;
        }

        return [] === $texts ? null : implode(' ', $texts);
    }

    public static function of(ElementInterface $element): ?string
    {
        return self::title($element) ?? self::fields($element);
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

    /**
     * The element's title, unless it has none.
     */
    public static function title(ElementInterface $element): ?string
    {
        $title = $element->title;

        return is_string($title) && '' !== trim($title) ? $title : null;
    }

    private static function fields(ElementInterface $element): ?string
    {
        $texts = [];

        foreach (Read::strings($element->getSerializedFieldValues()) as $html) {
            $text = self::stripped($html);

            if ('' === $text) {
                continue;
            }

            $texts[] = $text;
        }

        return [] === $texts ? null : implode(' ', $texts);
    }
}
