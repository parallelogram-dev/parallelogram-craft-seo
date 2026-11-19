<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function preg_match;
use function str_starts_with;

/**
 * The trackers a site can add, named as ParallelogramJS registers their
 * DeferTracker adapters (see its `site/guides/trackers.md`).
 *
 * @api
 */
enum Provider: string
{
    case Ga4             = 'ga4';
    case GoogleAds       = 'google-ads';
    case Gtm             = 'gtm';
    case MetaPixel       = 'meta-pixel';
    case TiktokPixel     = 'tiktok-pixel';
    case PinterestTag    = 'pinterest-tag';
    case LinkedinInsight = 'linkedin-insight';
    case BingUet         = 'bing-uet';
    case Hubspot         = 'hubspot';
    case Hotjar          = 'hotjar';
    case Clarity         = 'clarity';
    case Plausible       = 'plausible';
    case Fathom          = 'fathom';

    /**
     * The consent category the tracker waits for when consent is required.
     * Tag Manager manages consent for its own tags, and Plausible and Fathom
     * set no cookies, so they don't wait.
     */
    public function category(): ?string
    {
        return match ($this) {
            self::Ga4, self::Hotjar, self::Clarity   => 'analytics',
            self::Gtm, self::Plausible, self::Fathom => null,
            default                                  => 'marketing',
        };
    }

    /**
     * The config key the id goes in: `site` for Fathom, `scriptId` for a
     * Plausible site script (`pa-…`) and `domain` for its older shared one,
     * and `id` for everything else.
     */
    public function idKey(string $id): string
    {
        if (self::Fathom === $this) {
            return 'site';
        }

        if (self::Plausible === $this) {
            return str_starts_with($id, 'pa-') ? 'scriptId' : 'domain';
        }

        return 'id';
    }

    /**
     * Whether the id looks like one of this provider's, so a mistyped id is
     * caught when it's saved rather than failing silently in browsers.
     */
    public function isValidId(string $id): bool
    {
        return 1 === preg_match($this->pattern(), $id);
    }

    public function label(): string
    {
        return match ($this) {
            self::Ga4             => 'Google Analytics 4',
            self::GoogleAds       => 'Google Ads',
            self::Gtm             => 'Google Tag Manager',
            self::MetaPixel       => 'Meta Pixel',
            self::TiktokPixel     => 'TikTok Pixel',
            self::PinterestTag    => 'Pinterest Tag',
            self::LinkedinInsight => 'LinkedIn Insight Tag',
            self::BingUet         => 'Microsoft Advertising (UET)',
            self::Hubspot         => 'HubSpot',
            self::Hotjar          => 'Hotjar',
            self::Clarity         => 'Microsoft Clarity',
            self::Plausible       => 'Plausible',
            default               => 'Fathom',
        };
    }

    /**
     * The last provider, Fathom, is the `default` arm, so the match has no
     * branch that can't be reached.
     */
    private function pattern(): string
    {
        return match ($this) {
            self::Ga4                                                         => '/^G-[A-Z0-9]{4,20}$/',
            self::GoogleAds                                                   => '/^AW-\\d{6,15}$/',
            self::Gtm                                                         => '/^GTM-[A-Z0-9]{4,12}$/',
            self::MetaPixel, self::PinterestTag                               => '/^\\d{10,20}$/',
            self::TiktokPixel                                                 => '/^[A-Z0-9]{10,30}$/',
            self::LinkedinInsight, self::BingUet, self::Hubspot, self::Hotjar => '/^\\d{4,12}$/',
            self::Clarity                                                     => '/^[a-z0-9]{8,12}$/',
            self::Plausible => '/^(pa-[A-Za-z0-9_-]{4,64}|[a-z0-9-]+(\\.[a-z0-9-]+)+)$/',
            default         => '/^[A-Z0-9]{5,12}$/',
        };
    }
}
