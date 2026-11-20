<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\TrackerEntry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(TrackerEntry::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class TrackerEntryTest extends TestCase
{
    #[Test]
    public function readsRowsAndLeavesOutRowsWithoutATypeOrId(): void
    {
        static::assertEquals(
            [new TrackerEntry('ga4', 'G-ABC123'), new TrackerEntry('acme', '42')],
            TrackerEntry::listFrom([
                'trackers' => [
                    'r0' => ['type' => ' ga4 ', 'id' => ' G-ABC123 '],
                    'r1' => ['type' => 'gtm', 'id' => '  '],
                    'r2' => ['type' => '', 'id' => '1234'],
                    'r3' => 'not a row',
                    'r4' => ['type' => 'acme', 'id' => '42'],
                ],
            ]),
        );
    }

    #[Test]
    public function readsTheEarlierProviderKeyAndIdMap(): void
    {
        static::assertEquals(
            [
                new TrackerEntry('meta-pixel', '1234567890'),
                new TrackerEntry('ga4', 'G-ABC123'),
                new TrackerEntry('gtm', 'GTM-ABCD12'),
            ],
            TrackerEntry::listFrom([
                'trackers' => [['provider' => 'meta-pixel', 'id' => '1234567890']],
                'ids'      => ['ga4' => 'G-ABC123', 'gtm' => ' GTM-ABCD12', 'clarity' => ''],
            ]),
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $entry = new TrackerEntry('ga4', 'G-ABC123');

        static::assertEquals([$entry], TrackerEntry::listFrom(['trackers' => [$entry->toArray()]]));
    }
}
