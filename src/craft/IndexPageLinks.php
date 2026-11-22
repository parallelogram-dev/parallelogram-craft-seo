<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\base\ElementInterface;
use craft\fields\data\LinkData;
use craft\fields\Link;
use parallelogram\seo\profiles\IndexPageReference;

use function in_array;
use function trim;

/**
 * A profile's index page as Craft's own Link field: the input shown in the
 * profile editor, and the stored reference ({@see IndexPageReference}) read
 * from what it posts. Entries and categories are stored by UID rather than
 * the Link field's element ID, so project config moves between environments.
 *
 * @internal
 */
final class IndexPageLinks
{
    public const string HANDLE = 'indexPage';

    private const array ELEMENT_TYPES = ['entry', 'category'];

    /**
     * The Link field the editor shows: an entry, a category or an address.
     */
    public static function field(): Link
    {
        return new Link([
            'handle'       => self::HANDLE,
            'name'         => 'Index page',
            'types'        => [...self::ELEMENT_TYPES, 'url'],
            'typeSettings' => ['url' => ['allowRootRelativeUrls' => true]],
        ]);
    }

    /**
     * The stored reference as the Link field's value: an element by its
     * current ID, or an address. Null when there's none, or the element has
     * gone or isn't an entry or category.
     *
     * @return array{type: string, value: string}|null
     */
    public static function fieldValue(string $stored): ?array
    {
        $stored = trim($stored);

        if (IndexPageReference::isAddress($stored)) {
            return ['type' => 'url', 'value' => $stored];
        }

        $reference = IndexPageReference::parse($stored);

        if (null === $reference) {
            return null;
        }

        return match ($reference->kind) {
            IndexPageReference::URI => ['type' => 'url', 'value' => "/{$reference->value}"],
            IndexPageReference::UID => self::elementValue(
                Craft::$app->getElements()->getElementByUid($reference->value),
            ),
            default                 => self::elementValue(
                Craft::$app->getElements()->getElementById((int) $reference->value),
            ),
        };
    }

    /**
     * The reference to store for what the Link field posted: `{entry:<uid>:url}`
     * for an entry or category, the address for a link, or blank.
     */
    public static function fromPost(mixed $posted): string
    {
        $value = self::linkData($posted);

        if (null === $value) {
            return '';
        }

        $element = $value->getElement();

        if ($element instanceof ElementInterface) {
            $handle = $element::refHandle();
            $uid    = (string) $element->uid;

            return "{{$handle}:{$uid}:url}";
        }

        return trim($value->getValue());
    }

    /**
     * The field's input, showing the stored reference.
     */
    public static function inputHtml(string $stored): string
    {
        $field = self::field();

        return $field->getInputHtml($field->normalizeValue(self::fieldValue($stored), element: null), element: null);
    }

    private static function asLink(mixed $value): ?LinkData
    {
        return $value instanceof LinkData ? $value : null;
    }

    /**
     * @return array{type: string, value: string}|null
     */
    private static function elementValue(?ElementInterface $element): ?array
    {
        $handle = $element?->refHandle();
        $id     = (int) $element?->id;

        return (
            null === $handle || ! in_array($handle, self::ELEMENT_TYPES, strict: true)
                ? null
                : ['type' => $handle, 'value' => "{{$handle}:{$id}:url}"]
        );
    }

    private static function linkData(mixed $posted): ?LinkData
    {
        return $posted instanceof LinkData
            ? $posted
            : self::asLink(self::field()->normalizeValue($posted, element: null));
    }
}
