<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\schema;

use parallelogram\seo\schema\SchemaTypes;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SchemaTypes::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class SchemaTypesTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function provideValues(): array
    {
        return [
            'a price'              => ['offers.price', '1200', '1200'],
            'a name'               => ['availability.name', 'in stock', 'in stock'],
            'an availability word' => ['offers.availability', 'InStock', 'https://schema.org/InStock'],
            'lower case'           => ['offers.availability', 'preorder', 'https://schema.org/Preorder'],
            'words'                => ['offers.availability', 'in stock', 'https://schema.org/InStock'],
            'snake case'           => ['offers.availability', 'OUT_OF_STOCK', 'https://schema.org/OutOfStock'],
            'already a URL'        => ['availability', 'https://schema.org/SoldOut', 'https://schema.org/SoldOut'],
        ];
    }

    #[Test]
    public function knowsArticlesFromOtherTypes(): void
    {
        static::assertSame([true, false], [SchemaTypes::isArticle('BlogPosting'), SchemaTypes::isArticle('Product')]);
    }

    #[Test]
    public function knowsPageTypesFromOtherTypes(): void
    {
        static::assertSame([true, true, false], [
            SchemaTypes::isPage('WebPage'),
            SchemaTypes::isPage('CollectionPage'),
            SchemaTypes::isPage('Place'),
        ]);
    }

    #[Test]
    public function typesKnownNestedObjects(): void
    {
        static::assertSame([['@type' => 'Offer'], []], [SchemaTypes::nested('offers'), SchemaTypes::nested('colour')]);
    }

    #[Test]
    #[DataProvider('provideValues')]
    public function writesValuesAsSchemaOrgExpects(string $path, string $value, string $expected): void
    {
        static::assertSame($expected, SchemaTypes::value($path, $value));
    }
}
