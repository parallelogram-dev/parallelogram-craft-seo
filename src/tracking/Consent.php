<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use parallelogram\seo\support\Read;

use function array_key_exists;
use function in_array;

/**
 * Google Consent Mode v2 defaults for a site. They're sent as
 * `gtag('consent', 'default', …)` before any tag, and a consent banner
 * updates them by dispatching `p-seo:consent` on `window`.
 *
 * @api
 */
final readonly class Consent
{
    public const string DENIED = 'denied';

    public const string GRANTED = 'granted';

    /**
     * Every consent type, with the default most banners start from: nothing
     * granted except what the site needs to work and stay secure.
     */
    public const array DEFAULT_STATES = [
        'ad_storage'              => self::DENIED,
        'ad_user_data'            => self::DENIED,
        'ad_personalization'      => self::DENIED,
        'analytics_storage'       => self::DENIED,
        'functionality_storage'   => self::GRANTED,
        'personalization_storage' => self::DENIED,
        'security_storage'        => self::GRANTED,
    ];

    public const int DEFAULT_WAIT = 500;

    /**
     * @param array<string, string> $states `granted` or `denied` by consent type.
     * @param int $waitForUpdate Milliseconds tags wait for a banner's update before using the defaults.
     * @param list<RegionConsent> $regions Defaults for particular regions.
     */
    public function __construct(
        public bool $enabled = false,
        public array $states = self::DEFAULT_STATES,
        public int $waitForUpdate = self::DEFAULT_WAIT,
        public array $regions = [],
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $wait = Read::int($data['waitForUpdate'] ?? null) ?? self::DEFAULT_WAIT;

        return new self(
            Read::bool($data['enabled'] ?? null, default: false),
            self::states(Read::map($data['states'] ?? null)) + self::DEFAULT_STATES,
            $wait < 0 ? 0 : $wait,
            RegionConsent::listFrom($data['regions'] ?? null),
        );
    }

    /**
     * Keeps only known consent types with a state of `granted` or `denied`.
     *
     * @param array<string, string> $states
     *
     * @return array<string, string>
     */
    public static function states(array $states): array
    {
        $known = [];

        foreach ($states as $type => $state) {
            if (! self::isKnown($type, $state)) {
                continue;
            }

            $known[$type] = $state;
        }

        return $known;
    }

    private static function isKnown(string $type, string $state): bool
    {
        return (
            array_key_exists($type, self::DEFAULT_STATES)
                && in_array($state, [self::GRANTED, self::DENIED], strict: true)
        );
    }

    /**
     * @return array{enabled: bool, states: array<string, string>, waitForUpdate: int, regions: list<array{regions: list<string>, states: array<string, string>}>}
     */
    public function toArray(): array
    {
        $regions = [];

        foreach ($this->regions as $region) {
            $regions[] = $region->toArray();
        }

        return [
            'enabled'       => $this->enabled,
            'states'        => $this->states,
            'waitForUpdate' => $this->waitForUpdate,
            'regions'       => $regions,
        ];
    }
}
