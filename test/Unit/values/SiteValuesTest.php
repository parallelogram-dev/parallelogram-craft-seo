<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SiteValues::class)]
#[CoversClass(Patterns::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class SiteValuesTest extends TestCase
{
    #[Test]
    public function fallsBackToDefaultsForMissingOrWrongTypes(): void
    {
        static::assertEquals(
            new SiteValues(),
            SiteValues::fromArray(['siteName' => 3, 'titlePattern' => null, 'tracking' => 'x']),
        );
    }

    #[Test]
    public function readsANumericImageIdFromAForm(): void
    {
        static::assertSame(42, SiteValues::fromArray(['defaultImageId' => '42'])->defaultImageId);
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $data = [
            'siteName'           => 'IF Architecture',
            'defaultDescription' => 'Architecture and interiors.',
            'defaultImageId'     => 42,
            'titlePattern'       => '{title} – {siteName}',
            'descriptionPattern' => '{description}',
            'tracking'           => ['ga4' => 'G-123'],
        ];

        static::assertSame($data, SiteValues::fromArray($data)->toArray());
    }
}
