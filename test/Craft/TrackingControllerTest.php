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
use parallelogram\seo\tracking\RegionConsent;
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
    public function keepsTrackingWithAMistypedIdUnsaved(): void
    {
        $saved = new Tracking(['ga4' => 'G-ABC123']);
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', tracking: $saved));

        $failed = null === $this->post('p-seo/tracking/save', [
            'siteId'   => '1',
            'tracking' => ['ids' => ['ga4' => 'UA-12345-1']],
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
    public function savesTrackersAndConsentDefaultsAndKeepsTheOtherValues(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));

        $this->post('p-seo/tracking/save', [
            'siteId'   => '1',
            'tracking' => [
                'useParallelogramJs' => '',
                'ids'                => ['ga4' => 'G-ABC123', 'gtm' => ''],
                'consent'            => [
                    'enabled'       => '1',
                    'states'        => ['analytics_storage' => 'granted'],
                    'waitForUpdate' => '300',
                    'regions'       => 'AU: ad_storage=granted',
                ],
            ],
        ]);

        static::assertEquals(
            new SiteValues('IF', tracking: new Tracking(
                ['ga4' => 'G-ABC123'],
                useParallelogramJs: false,
                consent: new Consent(
                    enabled: true,
                    states: ['analytics_storage' => 'granted'] + Consent::DEFAULT_STATES,
                    waitForUpdate: 300,
                    regions: [new RegionConsent(['AU'], ['ad_storage' => 'granted'])],
                ),
            )),
            (new DbSiteValuesRepository())->forSite(1),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsTheCurrentSitesTracking(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', tracking: new Tracking(['gtm' => 'GTM-ABCD12'])));

        static::assertStringContainsString('GTM-ABCD12', $this->render($this->get('p-seo/tracking/edit')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsWhatAFailedSavePostedWithItsMistakes(): void
    {
        $html = $this->render($this->get('p-seo/tracking/edit', [
            'site'   => 'default',
            'posted' => Json::encode(['ids' => ['ga4' => 'UA-12345-1', 'gtm' => 'GTM-ABCD12']]),
        ]));

        static::assertSame(
            [true, true],
            [str_contains($html, 'UA-12345-1'), str_contains($html, 'look like a Google Analytics 4 id')],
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
