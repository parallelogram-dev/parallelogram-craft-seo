<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\helpers\Json;
use craft\web\UrlManager;
use Override;
use parallelogram\seo\controllers\TrackingController;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentPresets;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function str_contains;

/**
 * @internal
 */
#[CoversClass(TrackingController::class)]
#[Group('integration')]
#[Group('craft')]
final class TrackingControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private static function urlManager(): UrlManager
    {
        $manager = Craft::$app->getUrlManager();

        return $manager instanceof UrlManager ? $manager : Assert::fail('Craft uses its own URL manager.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheIdFromAPastedSnippet(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));

        $this->post('p-seo/tracking/save', [
            'siteId'   => '1',
            'tracking' => [
                'trackers' => ['r0' => [
                    'type' => 'meta-pixel',
                    'id'   => "<script>fbq('init', '1234567890');</script>",
                ]],
            ],
        ]);

        static::assertEquals(
            [new TrackerEntry('meta-pixel', '1234567890')],
            (new DbSiteValuesRepository())->forSite(1)->tracking->entries,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTrackingWithAMistypedIdUnsaved(): void
    {
        $saved = new Tracking([new TrackerEntry('ga4', 'G-ABC123')]);
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', tracking: $saved));

        $failed = null === $this->post('p-seo/tracking/save', [
            'siteId'   => '1',
            'tracking' => ['trackers' => ['r0' => ['type' => 'ga4', 'id' => 'UA-12345-1']]],
        ]);

        static::assertEquals(
            [true, $saved, true],
            [
                $failed,
                (new DbSiteValuesRepository())->forSite(1)->tracking,
                str_contains((string) (self::urlManager()->getRouteParams()['posted'] ?? ''), 'UA-12345-1'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTrackingWithATrackerNoLongerAvailableUnsaved(): void
    {
        static::assertNull($this->post('p-seo/tracking/save', [
            'siteId'   => '1',
            'tracking' => ['trackers' => [['type' => 'myspace', 'id' => '1']]],
        ]));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesTrackersAndConsentDefaultsAndKeepsTheOtherValues(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));

        $this->post('p-seo/tracking/save', [
            'siteId'   => '1',
            'tracking' => [
                'trackers' => [
                    'r0' => ['type' => 'ga4', 'id' => 'G-ABC123'],
                    'r1' => ['type' => 'gtm', 'id' => ''],
                    'r2' => ['type' => 'ga4', 'id' => 'G-XYZ789'],
                ],
                'consent'  => [
                    'enabled'       => '1',
                    'preset'        => 'custom',
                    'states'        => ['analytics_storage' => 'granted'],
                    'waitForUpdate' => '300',
                    'regions'       => ['r0' => ['region' => 'au', 'preset' => 'all']],
                ],
            ],
        ]);

        static::assertEquals(
            new SiteValues('IF', tracking: new Tracking(
                [new TrackerEntry('ga4', 'G-ABC123'), new TrackerEntry('ga4', 'G-XYZ789')],
                new Consent(
                    enabled: true,
                    states: ['analytics_storage' => 'granted'] + Consent::DEFAULT_STATES,
                    waitForUpdate: 300,
                    regions: [new RegionConsent(['AU'], ConsentPresets::states(ConsentPresets::ALL))],
                ),
            )),
            (new DbSiteValuesRepository())->forSite(1),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysTrackersAreLiveInTheLiveEnvironment(): void
    {
        $this->plugin()->setSettings(['liveEnvironment' => Craft::$app->env ?? '']);

        static::assertStringContainsString('"live":true', $this->render($this->get('p-seo/tracking/edit')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsTheCurrentSitesTrackingAndTheConsentItNeeds(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', tracking: new Tracking([
            new TrackerEntry('gtm', 'GTM-ABCD12'),
            new TrackerEntry('ga4', 'G-ABC123'),
        ])));

        $html = $this->render($this->get('p-seo/tracking/edit'));

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, 'GTM-ABCD12'),
                str_contains($html, 'Analytics cookies'),
                str_contains($html, 'data-p-seo-add-tracker'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsWhatAFailedSavePostedWithItsMistakes(): void
    {
        $html = $this->render($this->get('p-seo/tracking/edit', [
            'site'   => 'default',
            'posted' => Json::encode([
                'trackers' => [
                    ['type' => 'ga4', 'id' => 'UA-12345-1'],
                    ['type' => 'gtm', 'id' => 'GTM-ABCD12'],
                ],
            ]),
        ]));

        static::assertSame(
            [true, true],
            [str_contains($html, 'UA-12345-1'), str_contains($html, '"invalid":true')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setUpCpRequest();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
