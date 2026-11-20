<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function array_filter;
use function array_keys;
use function array_merge;
use function array_values;
use function in_array;
use function ksort;

/**
 * Consent as editors see it: a plain name for each of Google's consent
 * types, which types each consent category needs, and the presets the CP
 * offers instead of setting every type by hand. The CP's script reads the
 * same table (`consent.js`).
 *
 * @api
 */
final class ConsentPresets
{
    public const string ALL = 'all';

    public const string ANALYTICS = 'analytics';

    public const string ASK = 'ask';

    public const string CUSTOM = 'custom';

    /**
     * The consent types each category needs.
     */
    public const array CATEGORY_TYPES = [
        'analytics' => ['analytics_storage'],
        'marketing' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
    ];

    /**
     * Plain names for Google's consent types.
     */
    public const array LABELS = [
        'ad_storage'              => 'Advertising cookies',
        'ad_user_data'            => 'Sending data to Google for ads',
        'ad_personalization'      => 'Personalised ads',
        'analytics_storage'       => 'Analytics cookies',
        'functionality_storage'   => 'Remembering preferences',
        'personalization_storage' => 'Personalised content',
        'security_storage'        => 'Security',
    ];

    /**
     * Preset => [label, the types it grants beyond the defaults].
     */
    private const array PRESETS = [
        self::ASK       => ['Ask first', []],
        self::ANALYTICS => ['Allow analytics, ask for advertising', ['analytics_storage']],
        self::ALL       => [
            'Allow everything',
            ['analytics_storage', 'ad_storage', 'ad_user_data', 'ad_personalization', 'personalization_storage'],
        ],
    ];

    /**
     * The trackers' consent categories (`analytics`, `marketing`), in that
     * order, so the CP only asks about what they need.
     *
     * @param list<Tracker> $trackers
     *
     * @return list<string>
     */
    public static function categoriesOf(array $trackers): array
    {
        $needed = [];

        foreach ($trackers as $tracker) {
            $needed[] = $tracker->type->rules->category;
        }

        return array_values(array_filter(
            array_keys(self::CATEGORY_TYPES),
            static fn(string $category): bool => in_array($category, $needed, strict: true),
        ));
    }

    /**
     * The preset the states match, or Custom when none does.
     *
     * @param array<string, string> $states
     */
    public static function presetFor(array $states): string
    {
        $given = $states + Consent::DEFAULT_STATES;
        ksort($given);

        foreach (array_keys(self::PRESETS) as $preset) {
            $states = self::states($preset);
            ksort($states);

            if ($states === $given) {
                return $preset;
            }
        }

        return self::CUSTOM;
    }

    /**
     * The presets the CP offers for a region.
     *
     * @return array<string, string> Labels by preset.
     */
    public static function regionChoices(): array
    {
        $choices = [];

        foreach (self::PRESETS as $preset => [$label]) {
            $choices[$preset] = $label;
        }

        return $choices;
    }

    /**
     * The presets the CP offers for a site: Ask first, Allow analytics, and
     * Custom.
     *
     * @return array<string, string> Labels by preset.
     */
    public static function siteChoices(): array
    {
        $choices = self::regionChoices();
        unset($choices[self::ALL]);

        return $choices + [self::CUSTOM => 'Custom'];
    }

    /**
     * Every type's state under a preset; Custom (or anything unknown) is the
     * defaults.
     *
     * @return array<string, string>
     */
    public static function states(string $preset): array
    {
        $granted = self::PRESETS[$preset][1] ?? [];
        $states  = Consent::DEFAULT_STATES;

        foreach ($granted as $type) {
            $states[$type] = Consent::GRANTED;
        }

        return $states;
    }

    /**
     * The types the given categories need, in Google's order.
     *
     * @param list<string> $categories
     *
     * @return list<string>
     */
    public static function typesFor(array $categories): array
    {
        $needed = [];

        foreach ($categories as $category) {
            $needed[] = self::CATEGORY_TYPES[$category] ?? [];
        }

        $needed = array_merge(...$needed);

        return array_values(array_filter(
            array_keys(Consent::DEFAULT_STATES),
            static fn(string $type): bool => in_array($type, $needed, strict: true),
        ));
    }
}
