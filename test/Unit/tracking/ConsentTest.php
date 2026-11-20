<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentPresets;
use parallelogram\seo\tracking\RegionConsent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Consent::class)]
#[UsesClass(ConsentPresets::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class ConsentTest extends TestCase
{
    #[Test]
    public function knowsWhichPresetItsStatesMatch(): void
    {
        static::assertSame(
            ['ask', 'all', 'custom'],
            [
                (new Consent())->preset(),
                (new Consent(states: ConsentPresets::states(ConsentPresets::ALL)))->preset(),
                (new Consent(states: ['ad_storage' => 'granted'] + Consent::DEFAULT_STATES))->preset(),
            ],
        );
    }

    #[Test]
    public function listsARowForEachRegion(): void
    {
        $consent = new Consent(regions: [
            new RegionConsent(['AU', 'NZ'], ConsentPresets::states(ConsentPresets::ALL)),
            new RegionConsent(['FR'], ConsentPresets::states(ConsentPresets::ASK)),
        ]);

        static::assertSame(
            [
                ['region' => 'AU', 'preset' => 'all'],
                ['region' => 'NZ', 'preset' => 'all'],
                ['region' => 'FR', 'preset' => 'ask'],
            ],
            $consent->regionRows(),
        );
    }

    #[Test]
    public function readsAPresetFromTheControlPanelInsteadOfItsStates(): void
    {
        static::assertEquals(
            new Consent(true, ConsentPresets::states(ConsentPresets::ANALYTICS), 750, [
                new RegionConsent(['AU'], ConsentPresets::states(ConsentPresets::ALL)),
            ]),
            Consent::fromArray([
                'enabled'       => '1',
                'preset'        => 'analytics',
                'states'        => ['ad_storage' => 'granted'],
                'waitForUpdate' => '750',
                'regions'       => ['r1' => ['region' => 'au', 'preset' => 'all']],
            ]),
        );
    }

    #[Test]
    public function readsKnownCustomStatesOverTheDefaults(): void
    {
        static::assertEquals(
            new Consent(states: ['analytics_storage' => 'granted'] + Consent::DEFAULT_STATES),
            Consent::fromArray([
                'preset' => 'custom',
                'states' => ['analytics_storage' => 'granted', 'sneaky_storage' => 'granted', 'ad_storage' => 'maybe'],
            ]),
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $consent = new Consent(
            enabled: true,
            states: ['ad_storage' => 'granted'] + Consent::DEFAULT_STATES,
            waitForUpdate: 0,
            regions: [new RegionConsent(['NZ'], ['analytics_storage' => 'granted'])],
        );

        static::assertEquals($consent, Consent::fromArray($consent->toArray()));
    }

    #[Test]
    public function startsOffWithNothingGrantedButWhatTheSiteNeeds(): void
    {
        static::assertEquals(
            [new Consent(), new Consent(waitForUpdate: 0)],
            [Consent::fromArray([]), Consent::fromArray(['waitForUpdate' => -5])],
        );
    }
}
