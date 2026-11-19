<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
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
#[UsesClass(RegionConsent::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class ConsentTest extends TestCase
{
    #[Test]
    public function readsTheControlPanelForm(): void
    {
        $consent = Consent::fromArray([
            'enabled' => '1',
            'states'  => ['analytics_storage' => 'granted', 'sneaky_storage' => 'granted', 'ad_storage' => 'maybe'],
            'waitForUpdate' => '750',
            'regions'       => 'AU: ad_storage=granted',
        ]);

        static::assertEquals(
            new Consent(
                enabled: true,
                states: ['analytics_storage' => 'granted'] + Consent::DEFAULT_STATES,
                waitForUpdate: 750,
                regions: [new RegionConsent(['AU'], ['ad_storage' => 'granted'])],
            ),
            $consent,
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
