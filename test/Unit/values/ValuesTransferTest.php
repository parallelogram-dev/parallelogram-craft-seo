<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use InvalidArgumentException;
use JsonException;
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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ValuesTransfer::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(Defaults::class)]
#[UsesClass(Identity::class)]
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
final class ValuesTransferTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideBadFiles(): array
    {
        return [
            'not JSON'         => ['{', "The file isn't valid JSON: Syntax error"],
            'no version'       => ['{"sites": {}}', 'The file is not a Parallelogram SEO values export (version 1).'],
            'other version'    => [
                '{"version": 2, "sites": {}}',
                'The file is not a Parallelogram SEO values export (version 1).',
            ],
            'sites not object' => [
                '{"version": 1, "sites": 3}',
                'The file is not a Parallelogram SEO values export (version 1).',
            ],
            'site not object'  => [
                '{"version": 1, "sites": {"default": 3}}',
                'Each site in the export must be an object keyed by site handle.',
            ],
            'site list'        => [
                '{"version": 1, "sites": [{"siteName": "x"}]}',
                'Each site in the export must be an object keyed by site handle.',
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideBadFiles')]
    public function rejectsFilesThatAreNotExports(string $json, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        ValuesTransfer::import($json);
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function roundTripsSitesByHandle(): void
    {
        $sites = [
            'default' => new SiteValues('IF Architecture', new Defaults('Architecture and interiors.', 42)),
            'chinese' => new SiteValues('IF 建筑'),
        ];

        static::assertEquals($sites, ValuesTransfer::import(ValuesTransfer::export($sites)));
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function writesReadableJson(): void
    {
        static::assertStringContainsString('"siteName": "IF 建筑"', ValuesTransfer::export([
            'chinese' => new SiteValues('IF 建筑'),
        ]));
    }
}
