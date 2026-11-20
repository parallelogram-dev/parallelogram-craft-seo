<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use parallelogram\seo\tracking\TrackerTypes;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\tracking\TrackingOutput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(TrackingOutput::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(Consent::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(Provider::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(TrackerEntry::class)]
#[UsesClass(TrackerGroup::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[UsesClass(TrackerTypes::class)]
#[UsesClass(Tracking::class)]
#[Group('unit')]
final class TrackingOutputTest extends TestCase
{
    #[Test]
    public function asksForConsentOnlyWhenItIsOnAndThereIsATracker(): void
    {
        $tracker = new Tracker(Provider::Fathom->type(), 'ABCDEFGH');
        $on      = new Consent(enabled: true);

        static::assertSame([true, false, false], [
            (new TrackingOutput([$tracker], $on))->hasConsent(),
            (new TrackingOutput([], $on))->hasConsent(),
            (new TrackingOutput([$tracker]))->hasConsent(),
        ]);
    }

    #[Test]
    public function knowsWhenAGoogleTagIsOutput(): void
    {
        static::assertSame([true, true, false], [
            (new TrackingOutput([new Tracker(Provider::Gtm->type(), 'GTM-ABCD12')]))->hasGoogle(),
            (new TrackingOutput([
                new Tracker(Provider::Fathom->type(), 'ABCDEFGH'),
                new Tracker(Provider::GoogleAds->type(), 'AW-123456789'),
            ]))->hasGoogle(),
            (new TrackingOutput([new Tracker(Provider::MetaPixel->type(), '1234567890')]))->hasGoogle(),
        ]);
    }

    #[Test]
    public function outputsAPagesValidTrackersWithItsConsent(): void
    {
        $consent  = new Consent(enabled: true);
        $tracking = new Tracking([new TrackerEntry('ga4', 'G-ABC123'), new TrackerEntry('ga4', 'nope')], $consent);

        static::assertEquals(
            new TrackingOutput([new Tracker(Provider::Ga4->type(), 'G-ABC123')], $consent, useParallelogramJs: false),
            TrackingOutput::for($tracking, TrackerTypes::builtIn(), useParallelogramJs: false),
        );
    }
}
