<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentPresets;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use parallelogram\seo\tracking\TrackerTypes;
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
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(Consent::class)]
#[UsesClass(ConsentPresets::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(Provider::class)]
#[UsesClass(Read::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(TrackerEntry::class)]
#[UsesClass(TrackerGroup::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[UsesClass(TrackerTypes::class)]
#[Group('unit')]
final class TrackingTest extends TestCase
{
    #[Test]
    public function listsEntriesWhoseIdDoesNotLookRightOrWhoseTypeIsUnknown(): void
    {
        $tracking = new Tracking([
            new TrackerEntry('ga4', 'UA-12345-1'),
            new TrackerEntry('gtm', 'GTM-ABCD12'),
            new TrackerEntry('myspace', '1'),
        ]);

        static::assertEquals(
            [new TrackerEntry('ga4', 'UA-12345-1'), new TrackerEntry('myspace', '1')],
            $tracking->invalid(TrackerTypes::builtIn()),
        );
    }

    #[Test]
    public function outputsOnlyValidTrackersInTheOrderTheyWereAdded(): void
    {
        $tracking = new Tracking([
            new TrackerEntry('fathom', 'ABCDEFGH'),
            new TrackerEntry('ga4', 'G-ABC123'),
            new TrackerEntry('gtm', 'nope'),
            new TrackerEntry('ga4', 'G-XYZ789'),
            new TrackerEntry('myspace', '1'),
        ]);

        static::assertEquals(
            [
                new Tracker(Provider::Fathom->type(), 'ABCDEFGH'),
                new Tracker(Provider::Ga4->type(), 'G-ABC123'),
                new Tracker(Provider::Ga4->type(), 'G-XYZ789'),
            ],
            $tracking->trackers(TrackerTypes::builtIn()),
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $tracking = new Tracking(
            [new TrackerEntry('ga4', 'G-ABC123'), new TrackerEntry('acme', '42')],
            new Consent(
                enabled: true,
                regions: [new RegionConsent(['AU'], ConsentPresets::states(ConsentPresets::ALL))],
            ),
        );

        static::assertEquals([$tracking, new Tracking()], [
            Tracking::fromArray($tracking->toArray()),
            Tracking::fromArray([]),
        ]);
    }
}
