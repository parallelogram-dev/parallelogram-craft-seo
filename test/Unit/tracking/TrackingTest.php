<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\Tracking;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Tracking::class)]
#[UsesClass(Consent::class)]
#[UsesClass(Provider::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class TrackingTest extends TestCase
{
    #[Test]
    public function isEmptyUntilATrackerOrConsentDefaultsAreSet(): void
    {
        static::assertSame(
            [true, true, false, false],
            [
                (new Tracking())->isEmpty(),
                (new Tracking(['ga4' => 'not an id']))->isEmpty(),
                (new Tracking(['ga4' => 'G-ABC123']))->isEmpty(),
                (new Tracking(consent: new Consent(enabled: true)))->isEmpty(),
            ],
        );
    }

    #[Test]
    public function keepsKnownProvidersAndTrimsTheirIds(): void
    {
        static::assertEquals(
            new Tracking(['ga4' => 'G-ABC123', 'gtm' => 'GTM-ABCD12'], useParallelogramJs: false),
            Tracking::fromArray([
                'ids' => ['ga4' => ' G-ABC123 ', 'gtm' => 'GTM-ABCD12', 'myspace' => '1', 'clarity' => '  '],
                'useParallelogramJs' => '',
            ]),
        );
    }

    #[Test]
    public function listsIdsThatDoNotLookRight(): void
    {
        $tracking = new Tracking(['ga4' => 'UA-12345-1', 'gtm' => 'GTM-ABCD12', 'fathom' => 'nope']);

        static::assertSame([Provider::Ga4, Provider::Fathom], $tracking->invalid());
    }

    #[Test]
    public function outputsOnlyValidTrackersInProviderOrder(): void
    {
        $tracking = new Tracking(['fathom' => 'ABCDEFGH', 'ga4' => 'G-ABC123', 'gtm' => 'nope']);

        static::assertEquals(
            [new Tracker(Provider::Ga4, 'G-ABC123'), new Tracker(Provider::Fathom, 'ABCDEFGH')],
            $tracking->trackers(),
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $tracking = new Tracking(
            ['ga4' => 'G-ABC123'],
            useParallelogramJs: false,
            consent: new Consent(
                enabled: true,
                regions: [new RegionConsent(['AU'], ['ad_storage' => 'granted'])],
            ),
        );

        static::assertEquals([$tracking, new Tracking()], [
            Tracking::fromArray($tracking->toArray()),
            Tracking::fromArray([]),
        ]);
    }
}
