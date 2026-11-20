<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use parallelogram\seo\events\RegisterTrackerTypesEvent;
use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\TrackerTypes;
use yii\base\Component;

/**
 * The kinds of tracker a site can add: the built-in ones as modules have
 * changed them through `EVENT_REGISTER_TRACKER_TYPES` on the plugin.
 *
 * @internal
 */
final class TrackerTypeRegistry
{
    public const string EVENT = 'registerTrackerTypes';

    public static function from(Component $plugin): TrackerTypes
    {
        $event = new RegisterTrackerTypesEvent(['types' => BuiltInTrackers::all()]);
        $plugin->trigger(self::EVENT, $event);

        return TrackerTypes::of($event->types);
    }
}
