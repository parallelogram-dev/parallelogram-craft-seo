<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\SiteValues;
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
#[UsesClass(Consent::class)]
#[UsesClass(Provider::class)]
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
                'sameAs'    => ['https://www.instagram.com/ifarchitecture'],
                'searchUrl' => 'https://example.test/search?q={search_term_string}',
            ],
            'tracking'           => [
                'ids'                => ['ga4' => 'G-ABC123'],
                'useParallelogramJs' => false,
                'consent'            => [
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
        $tracking = new Tracking(['gtm' => 'GTM-ABCD12']);

        static::assertEquals(
            new SiteValues('IF', tracking: $tracking),
            (new SiteValues('IF', tracking: new Tracking(['ga4' => 'G-ABC123'])))->withTracking($tracking),
        );
    }
}
