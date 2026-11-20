<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Tracker::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(Provider::class)]
#[UsesClass(TrackerGroup::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[Group('unit')]
final class TrackerTest extends TestCase
{
    #[Test]
    public function addsAConsentCategoryOnlyWhereTheTrackerHasOne(): void
    {
        static::assertSame(
            [['id' => '1234567890'], ['id' => '1234567890', 'consent' => 'marketing'], ['domain' => 'example.com']],
            [
                (new Tracker(Provider::MetaPixel->type(), '1234567890'))->config(),
                (new Tracker(Provider::MetaPixel->type(), '1234567890'))->configWithConsent(),
                (new Tracker(Provider::Plausible->type(), 'example.com'))->configWithConsent(),
            ],
        );
    }
}
