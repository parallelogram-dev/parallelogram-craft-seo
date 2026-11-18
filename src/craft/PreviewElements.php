<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\base\Element;
use craft\base\ElementInterface;
use craft\helpers\Json;
use craft\web\Request;
use parallelogram\seo\support\Read;
use yii\base\InvalidConfigException;

use function assert;
use function is_a;

/**
 * The element an editor is working on, as posted by the SEO field's preview:
 * the saved element (a draft, a provisional draft or the canonical one), or
 * a new element of the posted type, with the form's unsaved values applied.
 *
 * @internal
 */
final class PreviewElements
{
    /**
     * Properties a new element may take from the post, so its profile can
     * be found.
     */
    private const array ATTRIBUTES = ['sectionId', 'typeId', 'groupId'];

    /**
     * The properties of an element the preview posts back, so a new element
     * can find its profile: its section, entry type or group, where it has
     * them.
     *
     * @return array<string, int>
     */
    public static function attributesOf(ElementInterface $element): array
    {
        $attributes = [];

        foreach (self::ATTRIBUTES as $name) {
            $value = Read::int($element->{$name} ?? null);

            if (null !== $value) {
                $attributes[$name] = $value;
            }
        }

        return $attributes;
    }

    /**
     * Null when the post names no element type, or an element that doesn't
     * exist.
     *
     * @throws InvalidConfigException When a new element can't be created.
     */
    public static function from(Request $request): ?ElementInterface
    {
        $type = Read::string($request->getBodyParam('elementType'));

        if (! is_a($type, Element::class, allow_string: true)) {
            return null;
        }

        $id      = Read::int($request->getBodyParam('elementId'));
        $siteId  = Read::int($request->getBodyParam('siteId'));
        $element = null === $id
            ? self::create(
                $type,
                $siteId,
                Read::array(Json::decodeIfJson(
                    Read::string($request->getBodyParam('elementAttributes')),
                )),
            )
            : Craft::$app->getElements()->getElementById($id, $type, $siteId);

        if (null === $element) {
            return null;
        }

        $element->setFieldValuesFromRequest('fields');
        $element->title = self::posted($request->getBodyParam('title'), $element->title);
        $element->slug  = self::posted($request->getBodyParam('slug'), $element->slug);

        return $element;
    }

    /**
     * @param class-string<Element> $type
     * @param array<array-key, mixed> $attributes
     *
     * @throws InvalidConfigException
     */
    private static function create(string $type, ?int $siteId, array $attributes): Element
    {
        $element = Craft::createObject(['class' => $type, 'siteId' => $siteId]);
        assert($element instanceof Element, description: 'The type was checked to be an element type.');

        foreach (self::ATTRIBUTES as $name) {
            $value = Read::int($attributes[$name] ?? null);

            if (null !== $value && $element->canSetProperty($name)) {
                Craft::configure($element, [$name => $value]);
            }
        }

        return $element;
    }

    /**
     * The posted text, or the current value when nothing was posted.
     */
    private static function posted(mixed $value, ?string $current): ?string
    {
        return null === $value ? $current : Read::scalar($value);
    }
}
