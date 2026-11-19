<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\Tracker;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Tracker::class)]
#[UsesClass(Provider::class)]
#[Group('unit')]
final class TrackerTest extends TestCase
{
    #[Test]
    public function addsAConsentCategoryOnlyWhereTheTrackerHasOne(): void
    {
        static::assertSame(
            [['id' => '1234567890'], ['id' => '1234567890', 'consent' => 'marketing'], ['domain' => 'example.com']],
            [
                (new Tracker(Provider::MetaPixel, '1234567890'))->config(),
                (new Tracker(Provider::MetaPixel, '1234567890'))->configWithConsent(),
                (new Tracker(Provider::Plausible, 'example.com'))->configWithConsent(),
            ],
        );
    }
}
