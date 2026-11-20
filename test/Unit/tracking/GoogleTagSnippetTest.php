<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\GoogleTagSnippet;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\SnippetTemplate;
use parallelogram\seo\tracking\Tracker;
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
#[CoversClass(GoogleTagSnippet::class)]
#[UsesClass(SnippetTemplate::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(Provider::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[Group('unit')]
final class GoogleTagSnippetTest extends TestCase
{
    #[Test]
    public function handlesGoogleAnalyticsAndAdsOnly(): void
    {
        static::assertSame([true, true, false], [
            GoogleTagSnippet::handles(new Tracker(Provider::Ga4->type(), 'G-ABC123')),
            GoogleTagSnippet::handles(new Tracker(Provider::GoogleAds->type(), 'AW-123456')),
            GoogleTagSnippet::handles(new Tracker(Provider::Gtm->type(), 'GTM-ABCD12')),
        ]);
    }

    #[Test]
    public function loadsGtagOnceAndConfiguresEveryTag(): void
    {
        static::assertSame(
            '<script nonce="n1" async src="https://www.googletagmanager.com/gtag/js?id=G-ABC123"></script>'
                . "<script nonce=\"n1\">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());"
                . "gtag('config','G-ABC123');gtag('config','AW-123456');</script>",
            GoogleTagSnippet::render(
                [new Tracker(Provider::Ga4->type(), 'G-ABC123'), new Tracker(Provider::GoogleAds->type(), 'AW-123456')],
                nonce: 'n1',
            ),
        );
    }

    #[Test]
    public function outputsNothingWithoutAGoogleTag(): void
    {
        static::assertSame('', GoogleTagSnippet::render([], nonce: 'n1'));
    }
}
