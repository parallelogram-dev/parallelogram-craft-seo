<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use InvalidArgumentException;
use JsonException;
use parallelogram\seo\rootfiles\RootFileTransfer;
use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\OpeningHours;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\ValuesTransfer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RootFileTransfer::class)]
#[UsesClass(ValuesTransfer::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Defaults::class)]
#[UsesClass(Identity::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(Read::class)]
#[UsesClass(Consent::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(TrackerEntry::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(OpeningHours::class)]
#[UsesClass(Presence::class)]
#[Group('unit')]
final class RootFileTransferTest extends TestCase
{
    #[Test]
    public function keepsOnlyTextBodiesKeyedByHandle(): void
    {
        static::assertSame(
            ['default' => ['ads' => 'x']],
            RootFileTransfer::fromExport(
                '{"version": 1, "sites": {"default": {"rootFiles": {"ads": "x", "llms": 3, "0": "y"}}}}',
            ),
        );
    }

    #[Test]
    public function readsAnExportFromBefore(): void
    {
        static::assertSame(['default' => []], RootFileTransfer::fromExport('{"version": 1, "sites": {"default": {}}}'));
    }

    #[Test]
    public function refusesFilesThatAreNotExports(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RootFileTransfer::fromExport('{"version": 2}');
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function roundTripsEachSitesBodiesEmptyOnesIncluded(): void
    {
        $bodies = ['default' => ['robots' => "User-agent: *\n", 'ads' => ''], 'chinese' => []];

        static::assertSame(
            $bodies,
            RootFileTransfer::fromExport(ValuesTransfer::export(
                ['default' => new SiteValues('IF'), 'chinese' => new SiteValues('IF 建筑')],
                ['default' => $bodies['default']],
            )),
        );
    }
}
