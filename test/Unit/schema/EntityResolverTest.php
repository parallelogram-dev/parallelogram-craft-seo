<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\schema;

use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\schema\EntityResolver;
use parallelogram\seo\schema\SchemaTypes;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\TestAsset\Fake\ArrayFields;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(EntityResolver::class)]
#[UsesClass(SchemaMapping::class)]
#[UsesClass(Chain::class)]
#[UsesClass(SchemaTypes::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class EntityResolverTest extends TestCase
{
    /**
     * @param array<string, list<string>> $properties
     * @param array<string, string> $fields
     *
     * @return array<array-key, mixed>
     */
    private static function properties(array $properties, array $fields = []): array
    {
        $mapping = SchemaMapping::from('Product', $properties) ?? new SchemaMapping('Product');

        return (new EntityResolver(new ArrayFields($fields)))->properties($mapping);
    }

    #[Test]
    public function buildsTypedNestedObjectsFromPaths(): void
    {
        static::assertSame(
            [
                'offers'   => [
                    '@type'         => 'Offer',
                    'price'         => '1200',
                    'priceCurrency' => 'AUD',
                    'availability'  => 'https://schema.org/InStock',
                ],
                'material' => ['name' => 'Oak'],
            ],
            self::properties(
                [
                    'offers.price'         => ['price'],
                    'offers.priceCurrency' => ['"AUD"'],
                    'offers.availability'  => ["'in stock'"],
                    'material.name'        => ['material'],
                ],
                ['price' => '1200', 'material' => 'Oak'],
            ),
        );
    }

    #[Test]
    public function collapsesWhitespaceAndSkipsBlankSteps(): void
    {
        static::assertSame(['sku' => 'IF 12'], self::properties(
            ['sku' => ['code', '""', 'default', 'sku']],
            ['code' => "  \n ", 'sku' => " IF\n 12 "],
        ));
    }

    #[Test]
    public function leavesOutPropertiesNothingGivesAndEmptyPaths(): void
    {
        static::assertSame([], self::properties(['sku' => ['sku'], '.' => ['"x"']]));
    }

    #[Test]
    public function replacesAValueWithANestedObjectAddedLater(): void
    {
        static::assertSame(
            ['brand' => ['@type' => 'Brand', 'name' => 'IF']],
            self::properties([
                'brand'      => ['"IF"'],
                'brand.name' => ['"IF"'],
            ]),
        );
    }
}
