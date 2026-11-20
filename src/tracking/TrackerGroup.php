<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * How the CP groups trackers when one is added.
 *
 * @api
 */
enum TrackerGroup: string
{
    case Analytics   = 'analytics';
    case Advertising = 'advertising';
    case Behaviour   = 'behaviour';

    public function label(): string
    {
        return match ($this) {
            self::Analytics   => 'Analytics',
            self::Advertising => 'Advertising',
            default           => 'Behaviour',
        };
    }
}
