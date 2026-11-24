<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function in_array;

/**
 * What a page outputs for tracking: the site's valid trackers, its consent
 * defaults, and whether ParallelogramJS loads the trackers (a plugin
 * setting) or each vendor's own snippet does.
 *
 * @api
 */
final readonly class TrackingOutput
{
    /**
     * Trackers that load Google's tags, which read Consent Mode.
     */
    public const array GOOGLE = ['ga4', 'google-ads', 'gtm'];

    /**
     * @param list<Tracker> $trackers
     */
    public function __construct(
        public array $trackers,
        public Consent $consent = new Consent(),
        public bool $useParallelogramJs = false,
    ) {}

    public static function for(Tracking $tracking, TrackerTypes $types, bool $useParallelogramJs): self
    {
        return new self($tracking->trackers($types), $tracking->consent, $useParallelogramJs);
    }

    /**
     * Whether consent defaults are output: Consent Mode is on and there's a
     * tracker for them to govern.
     */
    public function hasConsent(): bool
    {
        return $this->consent->enabled && [] !== $this->trackers;
    }

    /**
     * Whether a Google tag is among the trackers, so Consent Mode's gtag
     * calls are worth sending.
     */
    public function hasGoogle(): bool
    {
        foreach ($this->trackers as $tracker) {
            if (in_array($tracker->type->name, self::GOOGLE, strict: true)) {
                return true;
            }
        }

        return false;
    }
}
