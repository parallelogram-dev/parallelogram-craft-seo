<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Business;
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
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(DbSiteValuesRepository::class)]
#[Group('integration')]
#[Group('craft')]
final class DbSiteValuesRepositoryTest extends TestCase
{
    use UsesCraftAppTrait;

    #[Test]
    public function givesDefaultsForASiteWithoutValues(): void
    {
        static::assertEquals(new SiteValues(), (new DbSiteValuesRepository())->forSite(1));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesAndUpdatesASitesValues(): void
    {
        $repository = new DbSiteValuesRepository();
        $values     = new SiteValues(
            'IF',
            new Defaults('Architecture.'),
            new Patterns('{title}'),
            new Identity(
                'LocalBusiness',
                'IF Pty Ltd',
                null,
                new Presence(
                    [new SocialProfile(SocialNetwork::Instagram, 'https://www.instagram.com/if')],
                    'https://x.test/?q={search_term_string}',
                ),
                new Business(
                    phone: '+61 8 9000 0000',
                    hours: [new OpeningHours(['Monday'], '09:00', '17:00')],
                ),
            ),
            new Tracking([new TrackerEntry('ga4', 'G-ABC123')], new Consent(enabled: true)),
        );

        $repository->save(1, new SiteValues('Old'));
        $repository->save(1, $values);

        static::assertEquals($values, $repository->forSite(1));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
