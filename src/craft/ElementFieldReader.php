<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\elements\Asset;
use craft\elements\db\ElementQueryInterface;
use craft\helpers\ArrayHelper;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Override;
use parallelogram\seo\meta\FieldReaderInterface;
use parallelogram\seo\meta\Prose;
use parallelogram\seo\profiles\Step;
use Stringable;

use function array_keys;
use function is_float;
use function is_int;
use function is_string;

/**
 * Reads fallback-chain steps from a Craft element: its attributes, custom
 * fields, and related elements (`gallery[1]` is the second related asset).
 * Markup is stripped from text and a date is written in ISO 8601 (as
 * schema.org expects). A related element gives its title; one without a
 * title, or a block nested in the element (a Matrix block), gives the
 * text of its fields, and a step that names no index joins every such
 * block. Headings and other short pieces are left out of text when there is
 * a real paragraph ({@see ElementText}). A chosen-image step
 * (`asset:{uid}`) gives that asset, whatever the element ({@see ChosenImages}).
 *
 * @internal
 */
final readonly class ElementFieldReader implements FieldReaderInterface
{
    public function __construct(
        private ElementInterface $element,
    ) {}

    private static function asset(mixed $value, int $index): ?int
    {
        return match (true) {
            $value instanceof Asset                 => $value->id,
            $value instanceof ElementQueryInterface => self::asset($value->nth($index), index: 0),
            $value instanceof Collection            => self::asset($value->get($index), index: 0),
            default                                 => null,
        };
    }

    private static function element(mixed $value): ?ElementInterface
    {
        return $value instanceof ElementInterface ? $value : null;
    }

    /**
     * One item of a list, or, when the step named no index and that item is
     * an element without a title, the text of every element in the list.
     *
     * @param ElementQueryInterface|Collection<array-key, mixed>|null $list
     */
    private static function item(mixed $first, ElementQueryInterface|Collection|null $list): ?string
    {
        if (
            null === $list
            || ! $first instanceof ElementInterface
            || (
                ! ElementText::isBlock($first)
                && null !== ElementText::title($first)
            )
        ) {
            return self::plain($first, step: null);
        }

        $all      = $list->all();
        $elements = [];

        foreach (array_keys($all) as $key) {
            $element = self::element($all[$key] ?? null);

            if (null === $element) {
                continue;
            }

            $elements[] = $element;
        }

        return ElementText::joined($elements);
    }

    private static function plain(mixed $value, ?Step $step): ?string
    {
        $index = $step->index ?? 0;
        $whole = true !== $step?->indexed;

        return match (true) {
            is_string($value)                       => Prose::of($value),
            is_int($value) || is_float($value)      => (string) $value,
            $value instanceof DateTimeInterface     => $value->format(DateTimeInterface::ATOM),
            $value instanceof ElementInterface      => ElementText::of($value),
            $value instanceof ElementQueryInterface => self::item($value->nth($index), $whole ? $value : null),
            $value instanceof Collection            => self::item($value->get($index), $whole ? $value : null),
            $value instanceof Stringable            => Prose::of((string) $value),
            default                                 => null,
        };
    }

    #[Override]
    public function assetId(string $step): ?int
    {
        $parsed = Step::parse($step);

        return null === $parsed
            ? ChosenImages::id($step)
            : self::asset($this->value($parsed->handle), $parsed->index);
    }

    #[Override]
    public function text(string $step): ?string
    {
        $parsed = Step::parse($step);

        return null === $parsed ? null : self::plain($this->value($parsed->handle), $parsed);
    }

    private function value(string $handle): mixed
    {
        return ArrayHelper::getValue($this->element, $handle);
    }
}
