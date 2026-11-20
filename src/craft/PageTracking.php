<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\errors\SiteNotFoundException;
use parallelogram\seo\models\Settings;
use parallelogram\seo\tracking\TrackerTypes;
use parallelogram\seo\tracking\TrackingOutput;

/**
 * What the current page outputs for tracking, but only in the live
 * environment: staging and local copies never load trackers or send
 * consent defaults.
 *
 * @internal
 */
final class PageTracking
{
    /**
     * @throws SiteNotFoundException When there is no current site.
     */
    public static function current(Settings $settings, SeoService $seo, TrackerTypes $types): ?TrackingOutput
    {
        if (! $settings->isLive(Craft::$app->env ?? '')) {
            return null;
        }

        return TrackingOutput::for(
            $seo->tracking((int) Craft::$app->getSites()->getCurrentSite()->id),
            $types,
            $settings->useParallelogramJs,
        );
    }
}
