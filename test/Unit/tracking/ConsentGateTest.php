<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\ConsentGate;
use parallelogram\seo\tracking\GoogleTagSnippet;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\SnippetTemplate;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\VendorSnippets;
use PHPUnit\Framework\Attributes\CoversClass;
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
#[CoversClass(ConsentGate::class)]
#[UsesClass(GoogleTagSnippet::class)]
#[UsesClass(Provider::class)]
#[UsesClass(SnippetTemplate::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(VendorSnippets::class)]
#[Group('unit')]
final class ConsentGateTest extends TestCase
{
    #[Test]
    public function holdsASnippetInAnInertTemplateForItsCategory(): void
    {
        static::assertSame(
            '<template data-p-seo-consent="marketing"><script>fbq();</script></template>',
            ConsentGate::hold('marketing', snippet: '<script>fbq();</script>'),
        );
    }

    #[Test]
    public function holdsOnlyVendorsWhenThereAreNoOthers(): void
    {
        static::assertSame(
            ConsentGate::hold('marketing', snippet: VendorSnippets::head([new Tracker(
                Provider::MetaPixel,
                '1234567890',
            )], nonce: ''))
                . "\n"
                . ConsentGate::loader(''),
            ConsentGate::head([new Tracker(Provider::MetaPixel, '1234567890')], nonce: ''),
        );
    }

    #[Test]
    public function holdsVendorsWithAConsentCategoryAndAddsTheLoaderOnce(): void
    {
        $html = ConsentGate::head(
            [
                new Tracker(Provider::Ga4, 'G-ABC123'),
                new Tracker(Provider::Clarity, 'abcd1234ef'),
                new Tracker(Provider::Hubspot, '1234567'),
                new Tracker(Provider::Fathom, 'ABCDEFGH'),
            ],
            nonce: 'n1',
        );

        static::assertSame(
            [true, true, true, true, 1],
            [
                str_starts_with(
                    $html,
                    '<script nonce="n1" async src="https://www.googletagmanager.com/gtag/js?id=G-ABC123">',
                ),
                str_contains($html, '<template data-p-seo-consent="analytics"><script>(function(c,l,a,r,i,t,y)'),
                str_contains($html, '<template data-p-seo-consent="marketing"><script id="hs-script-loader"'),
                str_contains($html, '<script nonce="n1" src="https://cdn.usefathom.com/script.js"'),
                substr_count($html, ConsentGate::loader('n1')),
            ],
        );
    }

    #[Test]
    public function leavesOutHeldVendorsNoScriptFallbacks(): void
    {
        static::assertSame(
            '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-ABCD12" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>',
            ConsentGate::body([
                new Tracker(Provider::Gtm, 'GTM-ABCD12'),
                new Tracker(Provider::LinkedinInsight, '1234567'),
            ]),
        );
    }

    #[Test]
    public function leavesOutTheLoaderWhenNothingIsHeld(): void
    {
        static::assertSame(
            VendorSnippets::head([new Tracker(Provider::Gtm, 'GTM-ABCD12')], nonce: ''),
            ConsentGate::head([new Tracker(Provider::Gtm, 'GTM-ABCD12')], nonce: ''),
        );
    }

    #[Test]
    public function loadsHeldSnippetsWithTheLoadersNonceOnceTheirConsentStateIsGranted(): void
    {
        $loader = ConsentGate::loader('n1');

        static::assertSame(
            [true, true, true, true],
            [
                str_starts_with($loader, '<script nonce="n1">'),
                str_contains($loader, "m={analytics:'analytics_storage',marketing:'ad_storage'}"),
                str_contains($loader, "g[m[t.getAttribute('data-p-seo-consent')]]!=='granted'"),
                str_contains($loader, "t.hasAttribute('data-p-seo-active')"),
            ],
        );
    }

    #[Test]
    public function omitsTheNonceAttributeWithoutANonce(): void
    {
        static::assertTrue(str_starts_with(ConsentGate::loader(''), '<script>(function(w,d){'));
    }
}
