<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentPresets;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Days;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\OpeningHours;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SiteValues::class)]
#[CoversClass(Patterns::class)]
#[CoversClass(Defaults::class)]
#[UsesClass(Identity::class)]
#[UsesClass(Read::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(TrackerEntry::class)]
#[UsesClass(ConsentPresets::class)]
#[UsesClass(Presence::class)]
#[UsesClass(SocialProfile::class)]
#[UsesClass(SocialNetwork::class)]
#[UsesClass(Business::class)]
#[UsesClass(Address::class)]
#[UsesClass(OpeningHours::class)]
#[UsesClass(Days::class)]
#[UsesClass(Consent::class)]
#[UsesClass(RegionConsent::class)]
#[Group('unit')]
final class SiteValuesTest extends TestCase
{
    #[Test]
    public function fallsBackToDefaultsForMissingOrWrongTypes(): void
    {
        static::assertEquals(
            new SiteValues(),
            SiteValues::fromArray(['siteName' => 3, 'titlePattern' => null, 'tracking' => 'x']),
        );
    }

    #[Test]
    public function readsANumericImageIdFromAForm(): void
    {
        static::assertSame(42, SiteValues::fromArray(['defaultImageId' => '42'])->defaults->imageId);
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $data = [
            'siteName'           => 'IF Architecture',
            'defaultDescription' => 'Architecture and interiors.',
            'defaultImageId'     => 42,
            'titlePattern'       => '{title} – {siteName}',
            'descriptionPattern' => '{description}',
            'identity'           => [
                'type'      => 'ProfessionalService',
                'name'      => 'IF Architecture Pty Ltd',
                'logoId'    => 7,
                'profiles'  => [
                    ['type' => 'instagram', 'label' => '', 'url' => 'https://www.instagram.com/ifarchitecture'],
                ],
                'searchUrl' => 'https://example.test/search?q={search_term_string}',
                'business'  => [
                    'address' => [
                        'street'   => '1 Main St',
                        'locality' => 'Perth',
                        'region'   => 'WA',
                        'postcode' => '6000',
                        'country'  => 'AU',
                    ],
                    'phone'   => '+61 8 9000 0000',
                    'email'   => 'hello@example.test',
                    'hours'   => [['days' => ['Monday', 'Friday'], 'opens' => '09:00', 'closes' => '17:00']],
                ],
            ],
            'tracking'           => [
                'trackers' => [['type' => 'ga4', 'id' => 'G-ABC123']],
                'consent'  => [
                    'enabled'       => true,
                    'states'        => Consent::DEFAULT_STATES,
                    'waitForUpdate' => 500,
                    'regions'       => [],
                ],
            ],
        ];

        static::assertSame($data, SiteValues::fromArray($data)->toArray());
    }

    #[Test]
    public function swapsInNewTracking(): void
    {
        $tracking = new Tracking([new TrackerEntry('gtm', 'GTM-ABCD12')]);

        static::assertEquals(
            new SiteValues('IF', tracking: $tracking),
            (new SiteValues('IF', tracking: new Tracking([new TrackerEntry('ga4', 'G-ABC123')])))->withTracking(
                $tracking,
            ),
        );
    }
}
