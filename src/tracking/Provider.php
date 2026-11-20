<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * The built-in trackers, named as ParallelogramJS registers their
 * DeferTracker adapters (see its `site/guides/trackers.md`). What each one
 * is and does is in {@see BuiltInTrackers}.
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

    public function type(): TrackerType
    {
        return BuiltInTrackers::for($this);
    }
}
