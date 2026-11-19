<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SchemaMapping::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class SchemaMappingTest extends TestCase
{
    #[Test]
    public function isNothingWithoutAType(): void
    {
        static::assertNull(SchemaMapping::from('  ', ['sku' => ['sku']]));
    }

    #[Test]
    public function readsOnePropertyPerLineFromAForm(): void
    {
        $mapping = SchemaMapping::from(
            ' Product ',
            properties: "offers.price: price -> rrp\n\nnot a mapping\n sku : sku\nempty:\n: orphan",
        );

        static::assertEquals(
            new SchemaMapping('Product', [
                'offers.price' => new Chain(['price', 'rrp']),
                'sku'          => new Chain(['sku']),
            ]),
            $mapping,
        );
    }

    #[Test]
    public function roundTripsThroughProjectConfig(): void
    {
        $config = ['offers.price' => ['price'], 'offers.priceCurrency' => ['"AUD"']];

        static::assertSame($config, SchemaMapping::from('Product', $config)?->toConfig());
    }

    #[Test]
    public function skipsPropertiesWithoutAPathOrChain(): void
    {
        static::assertSame([], SchemaMapping::from('Place', [3 => ['x'], 'address' => []])?->properties);
    }

    #[Test]
    public function writesOnePropertyPerLineForTheForm(): void
    {
        $mapping = new SchemaMapping('Product', [
            'sku'          => new Chain(['sku']),
            'offers.price' => new Chain(['price', 'rrp']),
        ]);

        static::assertSame("sku: sku\noffers.price: price → rrp", $mapping->toLines());
    }
}
