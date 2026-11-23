<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\base\NestedElementInterface;
use craft\fields\BaseOptionsField;
use parallelogram\seo\meta\Prose;
use parallelogram\seo\support\Read;

use function array_keys;
use function array_merge;
use function in_array;
use function is_string;
use function trim;

/**
 * Plain text from elements. An element reads as its title; a block nested
 * in its owner (Craft 5's Matrix blocks, titled or not) or an element
 * without a title reads as the prose of its own fields ({@see Prose}), the
 * way SEOmatic summarised them. Option fields (dropdowns and the like) hold
 * settings, not text, so they are never read.
 *
 * @internal
 */
final class ElementText
{
    /**
     * Whether an element is a block nested in its owner, such as a Matrix
     * block in Craft 5, which reads as its fields even when it has a title.
     */
    public static function isBlock(ElementInterface $element): bool
    {
        return $element instanceof NestedElementInterface && null !== $element->getOwnerId();
    }

    /**
     * The field text of every element in a list, joined: the blocks of a
     * Matrix field read as one passage.
     *
     * @param list<ElementInterface> $elements
     */
    public static function joined(array $elements): ?string
    {
        $pieces = [];

        foreach ($elements as $element) {
            $pieces[] = self::fields($element);
        }

        return Prose::passage(array_merge(...$pieces));
    }

    public static function of(ElementInterface $element): ?string
    {
        return (self::isBlock($element) ? null : self::title($element)) ?? Prose::passage(self::fields($element));
    }

    /**
     * The element's title, unless it has none.
     */
    public static function title(ElementInterface $element): ?string
    {
        $title = $element->title;

        return is_string($title) && '' !== trim($title) ? $title : null;
    }

    /**
     * The pieces of text in an element's fields, paragraph by paragraph.
     *
     * @return list<string>
     */
    private static function fields(ElementInterface $element): array
    {
        $pieces  = [];
        $options = self::optionHandles($element);
        $values  = $element->getSerializedFieldValues();

        foreach (array_keys($values) as $handle) {
            if (in_array($handle, $options, strict: true)) {
                continue;
            }

            $pieces[] = Prose::paragraphs(Read::string($values[$handle] ?? null));
        }

        return array_merge(...$pieces);
    }

    /**
     * The handles of an element's option fields (dropdowns, radio buttons,
     * checkboxes and the like), whose values are settings rather than text.
     *
     * @return list<string>
     */
    private static function optionHandles(ElementInterface $element): array
    {
        $handles = [];

        foreach ($element->getFieldLayout()?->getCustomFields() ?? [] as $field) {
            if (! $field instanceof BaseOptionsField) {
                continue;
            }

            $handles[] = (string) $field->handle;
        }

        return $handles;
    }
}
