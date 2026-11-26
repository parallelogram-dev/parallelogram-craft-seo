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
use parallelogram\seo\craft\ChosenImages;
use parallelogram\seo\craft\ElementFieldReader;
use parallelogram\seo\craft\ElementText;
use parallelogram\seo\meta\Prose;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\test\TestAsset\Fake\BlockElement;
use parallelogram\seo\test\TestAsset\Fake\FieldsElement;
use parallelogram\seo\test\TestAsset\Fake\NestedBlockElement;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Twig\Markup;

/**
 * @internal
 */
#[CoversClass(ElementFieldReader::class)]
#[CoversClass(ElementText::class)]
#[CoversClass(ChosenImages::class)]
#[UsesClass(Prose::class)]
#[UsesClass(Chain::class)]
#[Group('integration')]
#[Group('craft')]
final class ElementFieldReaderTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @return array<string, array{mixed, string, string|null}>
     */
    public static function provideBlocks(): array
    {
        $one   = new BlockElement(['body' => '<p>One</p>', 'count' => 3, 'blank' => '  ']);
        $two   = new BlockElement(['body' => 'Two']);
        $empty = new BlockElement(['body' => '<br>']);

        return [
            'a block reads as its fields'      => [$one, 'value', 'One'],
            'a block with no text'             => [$empty, 'value', null],
            'blocks are joined'                => [new Collection([$one, $empty, $two]), 'value', 'One Two'],
            'an indexed block stands alone'    => [new Collection([$one, $two]), 'value[1]', 'Two'],
            'blocks with no text'              => [new Collection([$empty]), 'value', null],
            'other items are skipped'          => [new Collection([$one, 'loose']), 'value', 'One'],
            'a blank title counts as none'     => [new BlockElement(['body' => 'Text'], title: ' '), 'value', 'Text'],
            'a titled element gives its title' => [
                new Collection([new BlockElement(['body' => 'x'], 'Named')]),
                'value',
                'Named',
            ],
            'a list of text gives its first'   => [new Collection(['a', 'b']), 'value', 'a'],
            'option fields are not text'       => [
                new Collection([
                    new NestedBlockElement(['heading' => 'Chronology', 'headingTag' => 'h1'], dropdowns: [
                        'headingTag',
                    ]),
                ]),
                'value',
                'Chronology',
            ],
            'nested blocks read as their text' => [
                new Collection([
                    new NestedBlockElement(['heading' => 'About the Archive'], 'About the Archive'),
                    new NestedBlockElement([
                        'body' => '<p>The archive holds over 250 printed colour images and 100 prints.</p>',
                    ], 'Intro'),
                ]),
                'value',
                'The archive holds over 250 printed colour images and 100 prints.',
            ],
        ];
    }

    /**
     * @return array<string, array{mixed, string, string|null}>
     *
     * @throws DateInvalidTimeZoneException|DateMalformedStringException
     */
    public static function provideText(): array
    {
        return [
            'markup stripped'   => ['<p>Fish &amp; <b>chips</b></p>', 'value', 'Fish & chips'],
            'headings skipped'  => [
                '<h2>Biography</h2><p>Beginning in the early 1980s, Williams documented the streets.</p>',
                'value',
                'Beginning in the early 1980s, Williams documented the streets.',
            ],
            'short text kept'   => ['<h2>Terms</h2><p>Read these.</p>', 'value', 'Terms Read these.'],
            'integer'           => [12, 'value', '12'],
            'float'             => [1.5, 'value', '1.5'],
            'date'              => [
                new DateTimeImmutable('2026-11-19 09:30:00', new DateTimeZone('Australia/Melbourne')),
                'value',
                '2026-11-19T09:30:00+11:00',
            ],
            'stringable markup' => [new Markup('<em>Hi</em>', 'UTF-8'), 'value', 'Hi'],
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

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsAChosenAssetWhateverTheElement(): void
    {
        $image = $this->makeImage();

        static::assertSame(
            [$image->id, null],
            [
                self::reader('text')->assetId(Chain::assetStep((string) $image->uid)),
                self::reader('text')->assetId(Chain::assetStep('2c6d8f1e-4b3a-4c2d-9e8f-1a2b3c4d5e6f')),
            ],
        );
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
    public function neverReadsAnUntitledRelatedPageAsItsPlaceholderName(): void
    {
        $page = $this->makePage();

        static::assertNull(self::reader(Entry::find()->id($page->id))->text('value'));
    }

    #[Test]
    public function readsAttributesAndPaths(): void
    {
        $element        = new FieldsElement();
        $element->title = 'Nave';

        static::assertSame('Nave', (new ElementFieldReader($element))->text('title'));
    }

    #[Test]
    #[DataProvider('provideBlocks')]
    public function readsBlocksAsTheirFieldText(mixed $value, string $step, ?string $text): void
    {
        static::assertSame($text, self::reader($value)->text($step));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsNothingFromAnIndexedUntitledPageWithoutText(): void
    {
        $page = $this->makePage();

        static::assertNull(self::reader(Entry::find()->id($page->id))->text('value[0]'));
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
