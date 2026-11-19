<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use craft\elements\Asset;
use craft\elements\Entry;
use DateInvalidTimeZoneException;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Collection;
use Override;
use parallelogram\seo\craft\ElementFieldReader;
use parallelogram\seo\test\TestAsset\Fake\FieldsElement;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use Twig\Markup;

/**
 * @internal
 */
#[CoversClass(ElementFieldReader::class)]
#[Group('integration')]
#[Group('craft')]
final class ElementFieldReaderTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @return array<string, array{mixed, string, string|null}>
     *
     * @throws DateInvalidTimeZoneException|DateMalformedStringException
     */
    public static function provideText(): array
    {
        return [
            'markup stripped'   => ['<p>Fish &amp; <b>chips</b></p>', 'value', ' Fish &  chips  '],
            'integer'           => [12, 'value', '12'],
            'float'             => [1.5, 'value', '1.5'],
            'date'              => [
                new DateTimeImmutable('2026-11-19 09:30:00', new DateTimeZone('Australia/Melbourne')),
                'value',
                '2026-11-19T09:30:00+11:00',
            ],
            'stringable markup' => [new Markup('<em>Hi</em>', 'UTF-8'), 'value', ' Hi '],
            'collection item'   => [new Collection(['a', 'b']), 'value[1]', 'b'],
            'array'             => [['a'], 'value', null],
            'null'              => [null, 'value', null],
            'not a step'        => ['x', 'value[', null],
            'missing handle'    => ['x', 'nothing', null],
        ];
    }

    private static function reader(mixed $value): ElementFieldReader
    {
        $element        = new FieldsElement();
        $element->value = $value;

        return new ElementFieldReader($element);
    }

    #[Test]
    public function findsNoAssetInOtherValues(): void
    {
        static::assertSame([null, null], [
            self::reader('text')->assetId('value'),
            self::reader(new Asset())->assetId('value['),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsTheRelatedAssetAtAnIndex(): void
    {
        $first  = $this->makeImage(filename: 'first.jpg');
        $second = $this->makeImage(filename: 'second.jpg');

        static::assertSame(
            [$first->id, $second->id, $second->id, null],
            [
                self::reader($first)->assetId('value'),
                self::reader(Asset::find()->id([$first->id, $second->id])->fixedOrder())->assetId('value[1]'),
                self::reader(new Collection([$first, $second]))->assetId('value[1]'),
                self::reader(Asset::find()->id($first->id))->assetId('value[3]'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsARelatedElementAsText(): void
    {
        $page = $this->makePage();

        static::assertSame((string) $page, self::reader(Entry::find()->id($page->id))->text('value'));
    }

    #[Test]
    public function readsAttributesAndPaths(): void
    {
        $element        = new FieldsElement();
        $element->title = 'Nave';

        static::assertSame('Nave', (new ElementFieldReader($element))->text('title'));
    }

    #[Test]
    #[DataProvider('provideText')]
    public function readsTextFromAnyValue(mixed $value, string $step, ?string $text): void
    {
        static::assertSame($text, self::reader($value)->text($step));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
