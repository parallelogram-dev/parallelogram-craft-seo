<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentPresets;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function array_reverse;

/**
 * @internal
 */
#[CoversClass(ConsentPresets::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(Provider::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(TrackerGroup::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[Group('unit')]
final class ConsentPresetsTest extends TestCase
{
    #[Test]
    public function grantsEachPresetsTypesOverTheDefaults(): void
    {
        static::assertEquals(
            [
                Consent::DEFAULT_STATES,
                ['analytics_storage' => 'granted'] + Consent::DEFAULT_STATES,
                [
                    'ad_storage'              => 'granted',
                    'ad_user_data'            => 'granted',
                    'ad_personalization'      => 'granted',
                    'analytics_storage'       => 'granted',
                    'personalization_storage' => 'granted',
                ] + Consent::DEFAULT_STATES,
                Consent::DEFAULT_STATES,
            ],
            [
                ConsentPresets::states(ConsentPresets::ASK),
                ConsentPresets::states(ConsentPresets::ANALYTICS),
                ConsentPresets::states(ConsentPresets::ALL),
                ConsentPresets::states('unknown'),
            ],
        );
    }

    #[Test]
    public function labelsEveryConsentType(): void
    {
        static::assertSame(array_keys(Consent::DEFAULT_STATES), array_keys(ConsentPresets::LABELS));
    }

    #[Test]
    public function listsTheCategoriesTrackersNeedOnceAndInOrder(): void
    {
        static::assertSame(
            [['analytics', 'marketing'], []],
            [
                ConsentPresets::categoriesOf([
                    new Tracker(Provider::MetaPixel->type(), '1234567890'),
                    new Tracker(Provider::Gtm->type(), 'GTM-ABCD12'),
                    new Tracker(Provider::Ga4->type(), 'G-ABC123'),
                    new Tracker(Provider::Hubspot->type(), '1234567'),
                ]),
                ConsentPresets::categoriesOf([new Tracker(Provider::Fathom->type(), 'ABCDEFGH')]),
            ],
        );
    }

    #[Test]
    public function offersAllThreePresetsForRegionsAndCustomForTheSite(): void
    {
        static::assertSame(
            [
                ['ask', 'analytics', 'all'],
                ['ask', 'analytics', 'custom'],
            ],
            [array_keys(ConsentPresets::regionChoices()), array_keys(ConsentPresets::siteChoices())],
        );
    }

    #[Test]
    public function recognisesAPresetWhateverOrderItsStatesAreIn(): void
    {
        static::assertSame(
            ['all', 'analytics', 'ask', 'custom'],
            [
                ConsentPresets::presetFor(array_reverse(ConsentPresets::states(ConsentPresets::ALL))),
                ConsentPresets::presetFor(['analytics_storage' => 'granted']),
                ConsentPresets::presetFor([]),
                ConsentPresets::presetFor(['security_storage' => 'denied']),
            ],
        );
    }

    #[Test]
    public function showsTheConsentTypesTheCategoriesCoverInGooglesOrder(): void
    {
        static::assertSame(
            [['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage'], []],
            [ConsentPresets::typesFor(['marketing', 'analytics', 'unknown']), ConsentPresets::typesFor([])],
        );
    }
}
