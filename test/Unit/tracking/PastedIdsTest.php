<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\PastedIds;
use parallelogram\seo\tracking\Provider;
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
#[CoversClass(PastedIds::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(Consent::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(Provider::class)]
#[UsesClass(TrackerEntry::class)]
#[UsesClass(TrackerGroup::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[UsesClass(TrackerTypes::class)]
#[UsesClass(Tracking::class)]
#[Group('unit')]
final class PastedIdsTest extends TestCase
{
    #[Test]
    public function keepsTheIdFromAPastedSnippetAndSaysSo(): void
    {
        $consent = new Consent(enabled: true);

        static::assertEquals(
            [
                new Tracking(
                    [
                        new TrackerEntry('meta-pixel', '1234567890'),
                        new TrackerEntry('ga4', 'G-ABC123'),
                        new TrackerEntry('ga4', 'not an id'),
                        new TrackerEntry('myspace', '<script>'),
                    ],
                    $consent,
                ),
                ['Kept 1234567890 from the Meta Pixel snippet you pasted.'],
            ],
            PastedIds::extract(
                new Tracking(
                    [
                        new TrackerEntry('meta-pixel', "<script>fbq('init', '1234567890');</script>"),
                        new TrackerEntry('ga4', 'G-ABC123'),
                        new TrackerEntry('ga4', 'not an id'),
                        new TrackerEntry('myspace', '<script>'),
                    ],
                    $consent,
                ),
                TrackerTypes::builtIn(),
            ),
        );
    }
}
