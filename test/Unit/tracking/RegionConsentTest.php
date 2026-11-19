<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\RegionConsent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RegionConsent::class)]
#[UsesClass(Consent::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class RegionConsentTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function provideLinesWithoutDefaults(): array
    {
        return [
            'no colon'            => ['AU analytics_storage=granted'],
            'no regions'          => [': analytics_storage=granted'],
            'no states'           => ['AU:'],
            'an unknown type'     => ['AU: sneaky_storage=granted'],
            'a state without one' => ['AU: analytics_storage'],
            'a state not allowed' => ['AU: analytics_storage=maybe'],
        ];
    }

    #[Test]
    #[DataProvider('provideLinesWithoutDefaults')]
    public function ignoresLinesThatSetNothing(string $line): void
    {
        static::assertNull(RegionConsent::fromLine($line));
    }

    #[Test]
    public function readsALineOfRegionsAndStates(): void
    {
        static::assertEquals(
            new RegionConsent(['AU', 'US-CA'], ['analytics_storage' => 'granted', 'ad_storage' => 'denied']),
            RegionConsent::fromLine(' au, US-CA : analytics_storage = granted, ad_storage=denied '),
        );
    }

    #[Test]
    public function readsRegionsFromAnExportOrTheControlPanel(): void
    {
        $exported = [['regions' => ['NZ'], 'states' => ['ad_storage' => 'granted']], 'not a region'];
        $typed    = "AU: analytics_storage=granted\n\nnonsense";

        static::assertEquals(
            [
                [new RegionConsent(['NZ'], ['ad_storage' => 'granted']), new RegionConsent([], [])],
                [new RegionConsent(['AU'], ['analytics_storage' => 'granted'])],
            ],
            [RegionConsent::listFrom($exported), RegionConsent::listFrom($typed)],
        );
    }

    #[Test]
    public function writesTheLineItReads(): void
    {
        $region = new RegionConsent(['AU', 'NZ'], ['analytics_storage' => 'granted', 'ad_storage' => 'denied']);

        static::assertEquals(
            [$region, $region],
            [RegionConsent::fromLine($region->toLine()), RegionConsent::fromArray($region->toArray())],
        );
    }
}
