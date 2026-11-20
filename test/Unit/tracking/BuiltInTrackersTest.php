<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\SnippetTemplate;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;
use function array_unique;
use function count;

/**
 * @internal
 */
#[CoversClass(BuiltInTrackers::class)]
#[CoversClass(Provider::class)]
#[CoversClass(TrackerGroup::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(SnippetTemplate::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[Group('unit')]
final class BuiltInTrackersTest extends TestCase
{
    /**
     * @return array<string, array{Provider, string|null, ConsentSignal|null, TrackerGroup}>
     */
    public static function provideConsent(): array
    {
        return [
            'GA4'         => [Provider::Ga4, 'analytics', null, TrackerGroup::Analytics],
            'Google Ads'  => [Provider::GoogleAds, 'marketing', null, TrackerGroup::Advertising],
            'Tag Manager' => [Provider::Gtm, null, null, TrackerGroup::Analytics],
            'Meta'        => [Provider::MetaPixel, 'marketing', ConsentSignal::Meta, TrackerGroup::Advertising],
            'TikTok'      => [Provider::TiktokPixel, 'marketing', ConsentSignal::TikTok, TrackerGroup::Advertising],
            'Pinterest'   => [Provider::PinterestTag, 'marketing', null, TrackerGroup::Advertising],
            'LinkedIn'    => [Provider::LinkedinInsight, 'marketing', null, TrackerGroup::Advertising],
            'Bing'        => [Provider::BingUet, 'marketing', ConsentSignal::Uet, TrackerGroup::Advertising],
            'HubSpot'     => [Provider::Hubspot, 'marketing', null, TrackerGroup::Advertising],
            'Hotjar'      => [Provider::Hotjar, 'analytics', null, TrackerGroup::Behaviour],
            'Clarity'     => [Provider::Clarity, 'analytics', null, TrackerGroup::Behaviour],
            'Plausible'   => [Provider::Plausible, null, null, TrackerGroup::Analytics],
            'Fathom'      => [Provider::Fathom, null, null, TrackerGroup::Analytics],
        ];
    }

    /**
     * @return array<string, array{Provider, string, string}>
     */
    public static function provideGoogleSnippets(): array
    {
        return [
            'GA4 gtag'        => [
                Provider::Ga4,
                '<script async src="https://www.googletagmanager.com/gtag/js?id=G-ABC123XYZ"></script>',
                'G-ABC123XYZ',
            ],
            'Google Ads gtag' => [Provider::GoogleAds, "gtag('config', 'AW-123456789');", 'AW-123456789'],
            'Tag Manager'     => [
                Provider::Gtm,
                "})(window,document,'script','dataLayer','GTM-ABCD12');",
                'GTM-ABCD12',
            ],
            'Meta noscript'   => [
                Provider::MetaPixel,
                '<img src="https://www.facebook.com/tr?id=1234567890123456&ev=PageView">',
                '1234567890123456',
            ],
        ];
    }

    /**
     * @return array<string, array{Provider, string}>
     */
    public static function provideInvalidIds(): array
    {
        return [
            'GA4 without its prefix'    => [Provider::Ga4, 'ABC123'],
            'Google Ads with letters'   => [Provider::GoogleAds, 'AW-ABC'],
            'Tag Manager in lower case' => [Provider::Gtm, 'gtm-abcd12'],
            'Meta, too short'           => [Provider::MetaPixel, '12345'],
            'TikTok with a dash'        => [Provider::TiktokPixel, 'C4AB-123456789'],
            'Pinterest with letters'    => [Provider::PinterestTag, 'ABC1234567'],
            'LinkedIn with letters'     => [Provider::LinkedinInsight, 'li-1234'],
            'Bing, too short'           => [Provider::BingUet, '123'],
            'HubSpot with a script tag' => [Provider::Hubspot, '1234</script>'],
            'Hotjar with a quote'       => [Provider::Hotjar, "12345'"],
            'Clarity in upper case'     => [Provider::Clarity, 'ABCD1234'],
            'Plausible with a space'    => [Provider::Plausible, 'example com'],
            'Fathom in lower case'      => [Provider::Fathom, 'abcdefgh'],
        ];
    }

    /**
     * @return array<string, array{Provider, string}>
     */
    public static function provideValidIds(): array
    {
        return [
            'GA4'                   => [Provider::Ga4, 'G-ABC123XYZ'],
            'Google Ads'            => [Provider::GoogleAds, 'AW-123456789'],
            'Tag Manager'           => [Provider::Gtm, 'GTM-ABCD12'],
            'Meta'                  => [Provider::MetaPixel, '1234567890123456'],
            'TikTok'                => [Provider::TiktokPixel, 'C4ABC123DEF456GHI789'],
            'Pinterest'             => [Provider::PinterestTag, '2612345678901'],
            'LinkedIn'              => [Provider::LinkedinInsight, '1234567'],
            'Bing'                  => [Provider::BingUet, '12345678'],
            'HubSpot'               => [Provider::Hubspot, '1234567'],
            'Hotjar'                => [Provider::Hotjar, '1234567'],
            'Clarity'               => [Provider::Clarity, 'abcd1234ef'],
            'Plausible domain'      => [Provider::Plausible, 'ifarchitecture.com.au'],
            'Plausible site script' => [Provider::Plausible, 'pa-AbC_12-xyz'],
            'Fathom'                => [Provider::Fathom, 'ABCDEFGH'],
        ];
    }

    /**
     * @return array<string, array{Provider, string}>
     */
    public static function provideVendorSnippets(): array
    {
        return [
            'Meta'             => [Provider::MetaPixel, '1234567890123456'],
            'TikTok'           => [Provider::TiktokPixel, 'C4ABC123DEF456GHI789'],
            'Pinterest'        => [Provider::PinterestTag, '2612345678901'],
            'LinkedIn'         => [Provider::LinkedinInsight, '1234567'],
            'Bing'             => [Provider::BingUet, '12345678'],
            'HubSpot'          => [Provider::Hubspot, '1234567'],
            'Hotjar'           => [Provider::Hotjar, '1234567'],
            'Clarity'          => [Provider::Clarity, 'abcd1234ef'],
            'Plausible domain' => [Provider::Plausible, 'ifarchitecture.com.au'],
            'Plausible script' => [Provider::Plausible, 'pa-AbC_12-xyz'],
            'Fathom'           => [Provider::Fathom, 'ABCDEFGH'],
        ];
    }

    #[Test]
    public function describesEveryProviderInProviderOrder(): void
    {
        static::assertSame(
            array_map(static fn(Provider $provider): string => $provider->value, Provider::cases()),
            array_map(static fn(TrackerType $type): string => $type->name, BuiltInTrackers::all()),
        );
    }

    #[Test]
    #[DataProvider('provideVendorSnippets')]
    public function findsTheIdInItsOwnSnippet(Provider $provider, string $id): void
    {
        $type = $provider->type();

        static::assertSame($id, $type->extractId($type->headSnippet($id, nonce: 'n1')));
    }

    #[Test]
    #[DataProvider('provideGoogleSnippets')]
    public function findsTheIdInSnippetsTheVendorsHandOut(Provider $provider, string $snippet, string $id): void
    {
        static::assertSame($id, $provider->type()->extractId($snippet));
    }

    #[Test]
    #[DataProvider('provideConsent')]
    public function knowsWhichConsentEachTrackerWaitsForAndWhereItIsListed(
        Provider $provider,
        ?string $category,
        ?ConsentSignal $signal,
        TrackerGroup $group,
    ): void {
        $type = $provider->type();

        static::assertSame([$category, $signal, $group], [
            $type->rules->category,
            $type->rules->signal,
            $type->info->group,
        ]);
    }

    #[Test]
    public function labelsEachGroup(): void
    {
        static::assertSame(
            ['Analytics', 'Advertising', 'Behaviour'],
            array_map(static fn(TrackerGroup $group): string => $group->label(), TrackerGroup::cases()),
        );
    }

    #[Test]
    public function namesAndExplainsEveryProviderDifferently(): void
    {
        $types = BuiltInTrackers::all();

        static::assertSame(
            [count($types), count($types), count($types)],
            [
                count(array_unique(array_map(static fn(TrackerType $type): string => $type->info->label, $types))),
                count(array_unique(array_map(static fn(TrackerType $type): string => $type->info->where, $types))),
                count(array_unique(array_map(static fn(TrackerType $type): string => $type->info->helpUrl, $types))),
            ],
        );
    }

    #[Test]
    public function putsTheIdUnderTheKeyEachAdapterReads(): void
    {
        static::assertSame(
            ['id', 'site', 'scriptId', 'domain'],
            [
                Provider::Ga4->type()->idKey('G-ABC123'),
                Provider::Fathom->type()->idKey('ABCDEFGH'),
                Provider::Plausible->type()->idKey('pa-AbC123'),
                Provider::Plausible->type()->idKey('example.com'),
            ],
        );
    }

    #[Test]
    #[DataProvider('provideInvalidIds')]
    public function rejectsIdsThatDoNotLookLikeTheProvidersOwn(Provider $provider, string $id): void
    {
        static::assertFalse($provider->type()->isValidId($id));
    }

    #[Test]
    #[DataProvider('provideValidIds')]
    public function takesIdsInEachProvidersFormat(Provider $provider, string $id): void
    {
        static::assertTrue($provider->type()->isValidId($id));
    }
}
