<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentPresets;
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
#[UsesClass(ConsentPresets::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class RegionConsentTest extends TestCase
{
    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function provideClosestPresets(): array
    {
        return [
            'nothing granted'           => [['ad_storage' => 'denied'], ConsentPresets::ASK],
            'analytics granted'         => [['analytics_storage' => 'granted'], ConsentPresets::ANALYTICS],
            'advertising granted'       => [['ad_storage' => 'granted'], ConsentPresets::ALL],
            'advertising and analytics' => [ConsentPresets::states(ConsentPresets::ALL), ConsentPresets::ALL],
            'only personalisation'      => [['personalization_storage' => 'granted'], ConsentPresets::ASK],
        ];
    }

    #[Test]
    public function readsAControlPanelRowAsOneCountryWithAPreset(): void
    {
        static::assertEquals(
            [
                new RegionConsent(['AU'], ConsentPresets::states(ConsentPresets::ANALYTICS)),
                new RegionConsent(['NZ'], ConsentPresets::states(ConsentPresets::ASK)),
            ],
            [
                RegionConsent::fromArray(['region' => ' au ', 'preset' => 'analytics']),
                RegionConsent::fromArray(['region' => 'NZ']),
            ],
        );
    }

    #[Test]
    public function readsNothingFromAnythingButAList(): void
    {
        static::assertSame([], RegionConsent::listFrom('AU: analytics_storage=granted'));
    }

    #[Test]
    public function readsSavedRegionsAndLeavesOutOnesThatSetNothing(): void
    {
        static::assertEquals(
            [
                new RegionConsent(['NZ', 'US-CA'], ['ad_storage' => 'granted']),
                new RegionConsent(['AU'], ConsentPresets::states(ConsentPresets::ALL)),
            ],
            RegionConsent::listFrom([
                ['regions' => ['nz', 'US-CA'], 'states' => ['ad_storage' => 'granted', 'sneaky' => 'granted']],
                ['regions' => [], 'states' => ['ad_storage' => 'granted']],
                ['regions' => ['FR'], 'states' => ['ad_storage' => 'maybe']],
                ['region' => '', 'preset' => 'all'],
                'not a region',
                ['region' => 'AU', 'preset' => 'all'],
            ]),
        );
    }

    #[Test]
    public function roundTripsThroughAnArrayAndGivesOneRowPerRegion(): void
    {
        $region = new RegionConsent(['AU', 'NZ'], ConsentPresets::states(ConsentPresets::ANALYTICS));

        static::assertEquals(
            [
                $region,
                [['region' => 'AU', 'preset' => 'analytics'], ['region' => 'NZ', 'preset' => 'analytics']],
            ],
            [RegionConsent::fromArray($region->toArray()), $region->toRows()],
        );
    }

    /**
     * @param array<string, string> $states
     */
    #[Test]
    #[DataProvider('provideClosestPresets')]
    public function showsTheClosestPresetForSavedStates(array $states, string $preset): void
    {
        static::assertSame($preset, (new RegionConsent(['AU'], $states))->preset());
    }
}
