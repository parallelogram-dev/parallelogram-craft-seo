<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentPresets;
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
use parallelogram\seo\tracking\TrackingPage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function count;

/**
 * @internal
 */
#[CoversClass(TrackingPage::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(Consent::class)]
#[UsesClass(ConsentPresets::class)]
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
final class TrackingPageTest extends TestCase
{
    /**
     * @param array<string, string> $states
     */
    private static function pageWith(array $states): TrackingPage
    {
        return new TrackingPage(
            new Tracking(consent: new Consent(states: $states)),
            TrackerTypes::builtIn(),
            useParallelogramJs: true,
        );
    }

    #[Test]
    public function describesTheRowsAndWhereTheyAreOutputForTheScript(): void
    {
        $page = new TrackingPage(
            new Tracking(
                [new TrackerEntry('ga4', 'G-ABC123'), new TrackerEntry('ga4', 'nope')],
                new Consent(enabled: true),
            ),
            TrackerTypes::builtIn(),
            useParallelogramJs: false,
            notLiveIn: 'dev',
        );
        $payload = $page->payload();

        static::assertSame(
            [
                count(Provider::cases()),
                [
                    ['type' => 'ga4', 'id' => 'G-ABC123', 'invalid' => false],
                    ['type' => 'ga4', 'id' => 'nope', 'invalid' => true],
                ],
                ['consentEnabled' => true, 'useParallelogramJs' => false, 'live' => false, 'environment' => 'dev'],
            ],
            [count($payload['types']), $payload['rows'], $payload['flags']],
        );
    }

    #[Test]
    public function saysItIsLiveWithoutAnEnvironmentToName(): void
    {
        $page = new TrackingPage(new Tracking(), TrackerTypes::builtIn(), useParallelogramJs: true);

        static::assertSame(
            ['consentEnabled' => false, 'useParallelogramJs' => true, 'live' => true, 'environment' => ''],
            $page->payload()['flags'],
        );
    }

    #[Test]
    public function showsCustomForStatesNoSitePresetMatches(): void
    {
        static::assertSame(
            ['ask', 'analytics', 'custom', 'custom'],
            [
                self::pageWith(ConsentPresets::states(ConsentPresets::ASK))->preset(),
                self::pageWith(ConsentPresets::states(ConsentPresets::ANALYTICS))->preset(),
                self::pageWith(ConsentPresets::states(ConsentPresets::ALL))->preset(),
                self::pageWith(['ad_storage' => 'granted'] + Consent::DEFAULT_STATES)->preset(),
            ],
        );
    }

    #[Test]
    public function showsOnlyTheConsentTheValidTrackersNeed(): void
    {
        $page = new TrackingPage(
            new Tracking([new TrackerEntry('ga4', 'G-ABC123'), new TrackerEntry('meta-pixel', 'nope')]),
            TrackerTypes::builtIn(),
            useParallelogramJs: true,
        );

        static::assertSame([['analytics'], ['analytics_storage']], [$page->categories(), $page->shownTypes()]);
    }
}
