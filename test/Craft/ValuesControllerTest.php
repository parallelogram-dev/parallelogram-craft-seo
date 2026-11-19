<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\controllers\ValuesController;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\SiteValues;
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
    public function leavesTrackingToTheTrackingPage(): void
    {
        $tracking = new Tracking(['ga4' => 'G-ABC123']);
        (new DbSiteValuesRepository())->save(1, new SiteValues('Old', tracking: $tracking));

        $this->post('p-seo/values/save', [
            'siteId' => '1',
            'values' => ['siteName' => 'New', 'tracking' => ['ids' => ['gtm' => 'GTM-ABCD12']]],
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
                    'sameAs'    => "https://www.instagram.com/if\nhttps://www.linkedin.com/company/if",
                    'searchUrl' => '',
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
                    '',
                    $image->id,
                    [
                        'https://www.instagram.com/if',
                        'https://www.linkedin.com/company/if',
                    ],
                ),
            ],
            [$saved->siteName, $saved->defaults, $saved->patterns->title, $saved->identity],
        );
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
