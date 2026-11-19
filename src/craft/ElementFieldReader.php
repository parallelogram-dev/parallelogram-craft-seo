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
use parallelogram\seo\profiles\Step;
use Stringable;

use function html_entity_decode;
use function is_float;
use function is_int;
use function is_string;
use function preg_replace;

use const ENT_HTML5;
use const ENT_QUOTES;

/**
 * Reads fallback-chain steps from a Craft element: its attributes, custom
 * fields, and related elements (`gallery[1]` is the second related asset).
 * Markup is stripped from text, a related element gives its title, and a
 * date is written in ISO 8601 (as schema.org expects).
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

    private static function plain(mixed $value, int $index): ?string
    {
        return match (true) {
            is_string($value)                       => self::stripped($value),
            is_int($value) || is_float($value)      => (string) $value,
            $value instanceof DateTimeInterface     => $value->format(DateTimeInterface::ATOM),
            $value instanceof ElementQueryInterface => self::plain($value->nth($index), index: 0),
            $value instanceof Collection            => self::plain($value->get($index), index: 0),
            $value instanceof Stringable            => self::stripped((string) $value),
            default                                 => null,
        };
    }

    private static function stripped(string $html): string
    {
        return html_entity_decode(
            (string) preg_replace('/<[^>]*>/', replacement: ' ', subject: $html),
            ENT_QUOTES | ENT_HTML5,
            encoding: 'UTF-8',
        );
    }

    #[Override]
    public function assetId(string $step): ?int
    {
        $parsed = Step::parse($step);

        return null === $parsed ? null : self::asset($this->value($parsed->handle), $parsed->index);
    }

    #[Override]
    public function text(string $step): ?string
    {
        $parsed = Step::parse($step);

        return null === $parsed ? null : self::plain($this->value($parsed->handle), $parsed->index);
    }

    private function value(string $handle): mixed
    {
        return ArrayHelper::getValue($this->element, $handle);
    }
}
