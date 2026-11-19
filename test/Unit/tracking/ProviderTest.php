<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\Provider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;
use function array_unique;
use function count;

/**
 * @internal
 */
#[CoversClass(Provider::class)]
#[Group('unit')]
final class ProviderTest extends TestCase
{
    /**
     * @return array<string, array{Provider, string|null}>
     */
    public static function provideCategories(): array
    {
        return [
            'GA4'         => [Provider::Ga4, 'analytics'],
            'Google Ads'  => [Provider::GoogleAds, 'marketing'],
            'Tag Manager' => [Provider::Gtm, null],
            'Meta'        => [Provider::MetaPixel, 'marketing'],
            'TikTok'      => [Provider::TiktokPixel, 'marketing'],
            'Pinterest'   => [Provider::PinterestTag, 'marketing'],
            'LinkedIn'    => [Provider::LinkedinInsight, 'marketing'],
            'Bing'        => [Provider::BingUet, 'marketing'],
            'HubSpot'     => [Provider::Hubspot, 'marketing'],
            'Hotjar'      => [Provider::Hotjar, 'analytics'],
            'Clarity'     => [Provider::Clarity, 'analytics'],
            'Plausible'   => [Provider::Plausible, null],
            'Fathom'      => [Provider::Fathom, null],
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

    #[Test]
    #[DataProvider('provideCategories')]
    public function knowsWhichConsentCategoryEachTrackerWaitsFor(Provider $provider, ?string $category): void
    {
        static::assertSame($category, $provider->category());
    }

    #[Test]
    public function namesEveryProviderDifferently(): void
    {
        $labels = array_map(static fn(Provider $provider): string => $provider->label(), Provider::cases());

        static::assertCount(count(Provider::cases()), array_unique($labels));
    }

    #[Test]
    public function putsTheIdUnderTheKeyEachAdapterReads(): void
    {
        static::assertSame(
            ['id', 'site', 'scriptId', 'domain'],
            [
                Provider::Ga4->idKey('G-ABC123'),
                Provider::Fathom->idKey('ABCDEFGH'),
                Provider::Plausible->idKey('pa-AbC123'),
                Provider::Plausible->idKey('example.com'),
            ],
        );
    }

    #[Test]
    #[DataProvider('provideInvalidIds')]
    public function rejectsIdsThatDoNotLookLikeTheProvidersOwn(Provider $provider, string $id): void
    {
        static::assertFalse($provider->isValidId($id));
    }

    #[Test]
    #[DataProvider('provideValidIds')]
    public function takesIdsInEachProvidersFormat(Provider $provider, string $id): void
    {
        static::assertTrue($provider->isValidId($id));
    }
}
