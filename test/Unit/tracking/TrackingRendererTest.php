<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use JsonException;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentGate;
use parallelogram\seo\tracking\GoogleTagSnippet;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\SnippetTemplate;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\tracking\TrackingRenderer;
use parallelogram\seo\tracking\VendorSnippets;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function str_contains;
use function str_starts_with;

/**
 * @internal
 */
#[CoversClass(TrackingRenderer::class)]
#[UsesClass(Consent::class)]
#[UsesClass(ConsentGate::class)]
#[UsesClass(GoogleTagSnippet::class)]
#[UsesClass(Provider::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(SnippetTemplate::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(VendorSnippets::class)]
#[Group('unit')]
final class TrackingRendererTest extends TestCase
{
    /**
     * @throws JsonException
     */
    #[Test]
    public function holdsVendorSnippetsAndTheirFallbacksWhenConsentIsRequired(): void
    {
        $tracking = new Tracking(
            ['meta-pixel' => '1234567890', 'gtm' => 'GTM-ABCD12'],
            useParallelogramJs: false,
            consent: new Consent(enabled: true),
        );
        $head = TrackingRenderer::head($tracking, nonce: 'n1');

        static::assertSame(
            [true, true, false],
            [
                str_contains($head, '<template data-p-seo-consent="marketing"><script>!function(f,b,e,v,n,t,s)'),
                str_contains($head, ConsentGate::loader('n1')),
                str_contains(TrackingRenderer::body($tracking), 'facebook.com/tr'),
            ],
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function loadsVendorSnippetsStraightAwayWhenConsentModeIsOff(): void
    {
        $trackers = [new Tracker(Provider::MetaPixel, '1234567890')];

        static::assertSame(
            VendorSnippets::head($trackers, nonce: 'n1'),
            TrackingRenderer::head(new Tracking([
                'meta-pixel' => '1234567890',
            ], useParallelogramJs: false), nonce: 'n1'),
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function outputsBlocksWithoutCategoriesWhenConsentModeIsOff(): void
    {
        static::assertSame(
            ['<script type="application/json" data-defer-tracker="ga4">{"id":"G-ABC123"}</script>', ''],
            [TrackingRenderer::body(new Tracking(['ga4' => 'G-ABC123'])), TrackingRenderer::body(new Tracking())],
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function outputsDeferTrackerBlocksWithConsentCategories(): void
    {
        $tracking = new Tracking(
            ['ga4' => 'G-ABC123', 'plausible' => 'example.com'],
            consent: new Consent(enabled: true),
        );

        static::assertSame(
            '<script type="application/json" data-defer-tracker="ga4" nonce="n1">{"id":"G-ABC123","consent":"analytics"}</script>'
                . "\n"
                . '<script type="application/json" data-defer-tracker="plausible" nonce="n1">{"domain":"example.com"}</script>',
            TrackingRenderer::body($tracking, nonce: 'n1'),
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function outputsNoScriptFallbacksWithoutParallelogramJs(): void
    {
        static::assertSame(
            VendorSnippets::body([new Tracker(Provider::Gtm, 'GTM-ABCD12')]),
            TrackingRenderer::body(new Tracking(['gtm' => 'GTM-ABCD12'], useParallelogramJs: false)),
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function outputsNothingWithoutConsentModeOrVendorSnippets(): void
    {
        static::assertSame(['', ''], [
            TrackingRenderer::consent(new Consent()),
            TrackingRenderer::head(new Tracking(['ga4' => 'G-ABC123'])),
        ]);
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function putsConsentDefaultsBeforeTheVendorSnippets(): void
    {
        $tracking = new Tracking(['ga4' => 'G-ABC123'], useParallelogramJs: false, consent: new Consent(enabled: true));
        $head     = TrackingRenderer::head($tracking, nonce: 'n1');

        static::assertSame(
            [true, true],
            [
                str_starts_with($head, TrackingRenderer::consent($tracking->consent, nonce: 'n1') . "\n"),
                str_contains($head, "gtag('config','G-ABC123')"),
            ],
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function sendsConsentDefaultsAndListensForUpdates(): void
    {
        $consent = new Consent(
            enabled: true,
            states: ['ad_storage' => 'denied', 'analytics_storage' => 'granted'],
            waitForUpdate: 750,
            regions: [new RegionConsent(['AU'], ['ad_storage' => 'granted'])],
        );

        static::assertSame(
            '<script nonce="n1">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
                . "gtag('consent','default',{\"ad_storage\":\"denied\",\"analytics_storage\":\"granted\",\"wait_for_update\":750});"
                . "gtag('consent','default',{\"ad_storage\":\"granted\",\"region\":[\"AU\"]});"
                . "if(window.pSeoConsent&&typeof window.pSeoConsent==='object'){gtag('consent','update',window.pSeoConsent);}"
                . "window.addEventListener('p-seo:consent',function(e){if(e.detail&&typeof e.detail==='object'){window.pSeoConsent=Object.assign({},window.pSeoConsent,e.detail);gtag('consent','update',e.detail);}});</script>",
            TrackingRenderer::consent($consent, nonce: 'n1'),
        );
    }
}
