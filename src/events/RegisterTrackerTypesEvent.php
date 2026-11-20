<?php

declare(strict_types=1);

namespace parallelogram\seo\events;

use parallelogram\seo\tracking\TrackerType;
use yii\base\Event;

/**
 * Lets modules add kinds of tracker, or change or remove built-in ones,
 * before editors pick from them and pages output them. A type with a
 * built-in name replaces that one.
 *
 * @api
 */
final class RegisterTrackerTypesEvent extends Event
{
    /**
     * @var list<TrackerType>
     */
    public array $types = [];
}
