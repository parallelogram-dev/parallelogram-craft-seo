<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\helpers\Json;
use craft\web\UrlManager;
use Override;
use parallelogram\seo\controllers\ValuesController;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\tracking\TrackerEntry;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\OpeningHours;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;
use parallelogram\seo\web\assets\cp\CpAsset;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\NotFoundHttpException;

use function str_contains;

/**
 * @internal
 */
#[CoversClass(ValuesController::class)]
#[CoversClass(CpAsset::class)]
#[Group('integration')]
#[Group('craft')]
final class ValuesControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsValuesWithAProfileAddressThatIsNotAWebAddressUnsaved(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('Old'));

        $failed = null === $this->post('p-seo/values/save', [
            'siteId' => '1',
            'values' => [
                'siteName' => 'New',
                'identity' => ['profiles' => [['type' => 'instagram', 'url' => 'instagram.com/if']]],
            ],
        ]);
        $manager = Craft::$app->getUrlManager();

        static::assertSame(
            [true, 'Old', true],
            [
                $failed,
                (new DbSiteValuesRepository())->forSite(1)->siteName,
                $manager instanceof UrlManager
                    && str_contains((string) ($manager->getRouteParams()['posted'] ?? ''), 'instagram.com'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTrackingToTheTrackingPage(): void
    {
        $tracking = new Tracking([new TrackerEntry('ga4', 'G-ABC123')]);
        (new DbSiteValuesRepository())->save(1, new SiteValues('Old', tracking: $tracking));

        $this->post('p-seo/values/save', [
            'siteId' => '1',
            'values' => ['siteName' => 'New', 'tracking' => ['trackers' => [['type' => 'gtm', 'id' => 'GTM-ABCD12']]]],
        ]);

        static::assertEquals($tracking, (new DbSiteValuesRepository())->forSite(1)->tracking);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesASiteThatDoesNotExist(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->get('p-seo/values/edit', ['site' => 'nowhere']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesTheValuesPosted(): void
    {
        $image = $this->makeImage();

        $this->post('p-seo/values/save', [
            'siteId' => '1',
            'values' => [
                'siteName'           => 'IF Architecture',
                'defaultDescription' => 'Architecture and interiors.',
                'defaultImageId'     => [(string) $image->id],
                'titlePattern'       => '{title} – {siteName}',
                'descriptionPattern' => '{description}',
                'identity'           => [
                    'type'      => 'ProfessionalService',
                    'name'      => '',
                    'logoId'    => [(string) $image->id],
                    'profiles'  => [
                        'r0' => ['type' => '', 'label' => '', 'url' => 'https://www.instagram.com/if'],
                        'r1' => ['type' => 'linkedin', 'label' => '', 'url' => 'https://www.linkedin.com/company/if'],
                    ],
                    'searchUrl' => '',
                    'business'  => [
                        'address' => ['locality' => 'Perth', 'country' => 'AU'],
                        'phone'   => '+61 8 9000 0000',
                        'hours'   => ['r0' => ['days' => 'Monday,Tuesday', 'opens' => '9:00', 'closes' => '17:00']],
                    ],
                ],
            ],
        ]);

        $saved = (new DbSiteValuesRepository())->forSite(1);

        static::assertEquals(
            [
                'IF Architecture',
                new Defaults('Architecture and interiors.', $image->id),
                '{title} – {siteName}',
                new Identity(
                    'ProfessionalService',
                    Identity::DEFAULT_NAME,
                    $image->id,
                    new Presence([
                        new SocialProfile(SocialNetwork::Instagram, 'https://www.instagram.com/if'),
                        new SocialProfile(SocialNetwork::LinkedIn, 'https://www.linkedin.com/company/if'),
                    ]),
                    new Business(
                        new Address(
                            locality: 'Perth',
                            country: 'AU',
                        ),
                        '+61 8 9000 0000',
                        hours: [new OpeningHours(['Monday', 'Tuesday'], '09:00', '17:00')],
                    ),
                ),
            ],
            [$saved->siteName, $saved->defaults, $saved->patterns->title, $saved->identity],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsNoLogoForOneThatWasDeleted(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF', identity: new Identity(logoId: 999_999)));

        static::assertStringContainsString('IF', $this->render($this->get('p-seo/values/edit')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsTheCurrentSitesValues(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF Architecture'));

        static::assertStringContainsString('IF Architecture', $this->render($this->get('p-seo/values/edit')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsTheDefaultImageOfANamedSite(): void
    {
        $image = $this->makeImage(filename: 'default-image.jpg');
        $logo  = $this->makeImage(filename: 'logo-image.jpg');
        (new DbSiteValuesRepository())->save(1, new SiteValues(
            'IF',
            new Defaults(imageId: (int) $image->id),
            identity: new Identity(logoId: (int) $logo->id),
        ));
        $html = $this->render($this->get('p-seo/values/edit', ['site' => 'default']));

        static::assertSame(
            [true, true],
            [str_contains($html, 'default-image'), str_contains($html, 'logo-image')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsWhatAFailedSavePostedWithItsWarnings(): void
    {
        $html = $this->render($this->get('p-seo/values/edit', [
            'site'   => 'default',
            'posted' => Json::encode([
                'siteName' => 'Posted name',
                'identity' => [
                    'type'     => 'ProfessionalService',
                    'profiles' => [['type' => 'facebook', 'url' => 'https://instagram.com/if']],
                ],
            ]),
        ]));

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, 'Posted name'),
                str_contains($html, 'looks like Instagram'),
                str_contains($html, 'data-p-seo-business'),
            ],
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
