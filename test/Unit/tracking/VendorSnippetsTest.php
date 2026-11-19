<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\GoogleTagSnippet;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\SnippetTemplate;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\VendorSnippets;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function str_contains;
use function str_starts_with;
use function substr_count;

/**
 * @internal
 */
#[CoversClass(VendorSnippets::class)]
#[UsesClass(GoogleTagSnippet::class)]
#[UsesClass(SnippetTemplate::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(Provider::class)]
#[Group('unit')]
final class VendorSnippetsTest extends TestCase
{
    /**
     * @return array<string, array{Provider, string, string}>
     */
    public static function provideHeadSnippets(): array
    {
        return [
            'Tag Manager'      => [Provider::Gtm, 'GTM-ABCD12', "'dataLayer','GTM-ABCD12'"],
            'Meta'             => [Provider::MetaPixel, '1234567890', "fbq('init','1234567890')"],
            'TikTok'           => [Provider::TiktokPixel, 'C4ABC123DEF456', "ttq.load('C4ABC123DEF456')"],
            'Pinterest'        => [Provider::PinterestTag, '2612345678901', "pintrk('load','2612345678901')"],
            'LinkedIn'         => [Provider::LinkedinInsight, '1234567', "_linkedin_partner_id='1234567'"],
            'Bing'             => [Provider::BingUet, '12345678', "ti:'12345678'"],
            'HubSpot'          => [Provider::Hubspot, '1234567', 'https://js.hs-scripts.com/1234567.js'],
            'Hotjar'           => [Provider::Hotjar, '1234567', 'hjid:1234567,'],
            'Clarity'          => [Provider::Clarity, 'abcd1234ef', "'script','abcd1234ef'"],
            'Plausible domain' => [Provider::Plausible, 'example.com', 'data-domain="example.com"'],
            'Plausible script' => [Provider::Plausible, 'pa-AbC123', 'https://plausible.io/js/pa-AbC123.js'],
            'Fathom'           => [Provider::Fathom, 'ABCDEFGH', 'data-site="ABCDEFGH"'],
        ];
    }

    #[Test]
    #[DataProvider('provideHeadSnippets')]
    public function outputsEachVendorsSnippetWithTheNonce(Provider $provider, string $id, string $expected): void
    {
        $html = VendorSnippets::head([new Tracker($provider, $id)], nonce: 'n1');

        static::assertSame([true, true], [
            str_contains($html, $expected),
            str_starts_with($html, '<script nonce="n1"'),
        ]);
    }

    #[Test]
    public function outputsNoScriptFallbacksOnlyForVendorsThatHaveThem(): void
    {
        static::assertSame(
            '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-ABCD12" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>'
                . "\n"
                . '<noscript><img height="1" width="1" style="display:none" alt="" src="https://px.ads.linkedin.com/collect/?pid=1234567&amp;fmt=gif"></noscript>',
            VendorSnippets::body([
                new Tracker(Provider::Gtm, 'GTM-ABCD12'),
                new Tracker(Provider::Clarity, 'abcd1234ef'),
                new Tracker(Provider::LinkedinInsight, '1234567'),
            ]),
        );
    }

    #[Test]
    public function putsTheGoogleTagFirst(): void
    {
        $html = VendorSnippets::head(
            [new Tracker(Provider::Gtm, 'GTM-ABCD12'), new Tracker(Provider::Ga4, 'G-ABC123')],
            nonce: '',
        );

        static::assertSame(
            [true, 1],
            [
                str_starts_with($html, '<script async src="https://www.googletagmanager.com/gtag/js?id=G-ABC123">'),
                substr_count($html, needle: 'GTM-ABCD12'),
            ],
        );
    }
}
