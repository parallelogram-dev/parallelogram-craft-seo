<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\test\TestAsset\Fake\InMemorySiteValues;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SiteNameFallback;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SiteNameFallback::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Defaults::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(Identity::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(Read::class)]
#[UsesClass(Consent::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(Presence::class)]
#[Group('unit')]
final class SiteNameFallbackTest extends TestCase
{
    private static function fallback(InMemorySiteValues $values): SiteNameFallback
    {
        return new SiteNameFallback($values, static fn(int $siteId): string => "Craft site {$siteId}");
    }

    #[Test]
    public function keepsTheSeoSiteNameWhenOneIsSet(): void
    {
        $values = new InMemorySiteValues([2 => new SiteValues('Acme')]);

        static::assertSame('Acme', self::fallback($values)->forSite(2)->siteName);
    }

    #[Test]
    public function keepsTheSitesOtherValues(): void
    {
        $saved  = new SiteValues('', patterns: new Patterns('{title} — {siteName}'));
        $values = new InMemorySiteValues([2 => $saved]);

        static::assertSame('{title} — {siteName}', self::fallback($values)->forSite(2)->patterns->title);
    }

    #[Test]
    public function namesASiteWithoutAnSeoSiteNameAfterCraftsSite(): void
    {
        static::assertSame('Craft site 2', self::fallback(new InMemorySiteValues())->forSite(2)->siteName);
    }

    #[Test]
    public function savesWhatItIsGivenUnchanged(): void
    {
        $values = new InMemorySiteValues();
        self::fallback($values)->save(3, new SiteValues());

        static::assertSame('', $values->forSite(3)->siteName);
    }
}
