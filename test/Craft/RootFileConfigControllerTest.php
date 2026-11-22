<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\controllers\RootFileConfigController;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\Response;

use function str_contains;

/**
 * @internal
 */
#[CoversClass(RootFileConfigController::class)]
#[Group('integration')]
#[Group('craft')]
final class RootFileConfigControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private static function location(mixed $response): string
    {
        return $response instanceof Response ? (string) $response->headers->get('Location') : '';
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsAFile(): void
    {
        $this->post('p-seo/root-file-config/save', [
            'handle'       => 'appAds',
            'path'         => '/app-ads.txt',
            'contentType'  => '',
            'environments' => 'production, staging',
        ]);

        static::assertEquals(
            new RootFile('appAds', 'app-ads.txt', environments: ['production', 'staging']),
            RootFileServices::config()->all()->byHandle('appAds'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsAKindOfFileAndOpensItWithItsExampleText(): void
    {
        $location = self::location($this->post('p-seo/root-file-config/add', ['siteId' => '1', 'kind' => 'android']));

        static::assertSame(
            ['.well-known/assetlinks.json', 'application/json', null, true],
            [
                RootFileServices::config()->all()->byHandle('assetlinks')?->path,
                RootFileServices::config()->all()->byHandle('assetlinks')?->contentType,
                (new DbRootFileBodies())->find(1, handle: 'assetlinks'),
                str_contains($location, 'crawler-files/default/assetlinks?starter=android'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsAVerificationFileWithItsCodeForTheSite(): void
    {
        $location = self::location($this->post('p-seo/root-file-config/add', [
            'siteId' => '1',
            'kind'   => 'verification',
            'file'   => ['name' => 'google1234abcd.html', 'code' => 'google-site-verification: google1234abcd.html'],
        ]));

        static::assertSame(
            ["google-site-verification: google1234abcd.html\n", true],
            [
                (new DbRootFileBodies())->find(1, handle: 'google1234abcd'),
                '' !== $location && ! str_contains($location, 'starter'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsABuiltInFilesPath(): void
    {
        $this->post('p-seo/root-file-config/save', [
            'handle'       => 'robots',
            'path'         => 'other.txt',
            'environments' => '*',
        ]);

        static::assertSame('robots.txt', RootFileServices::config()->all()->byHandle('robots')?->path);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesABadHandleOrPath(): void
    {
        static::assertSame(
            [null, null],
            [
                $this->post('p-seo/root-file-config/save', ['handle' => '1st', 'path' => 'a.txt']),
                RootFileServices::config()->all()->byHandle('1st'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAFileItCannotAdd(): void
    {
        static::assertSame(
            [null, null],
            [
                $this->post('p-seo/root-file-config/add', [
                    'siteId' => '1',
                    'kind'   => 'custom',
                    'file'   => [
                        'path' => 'robots.txt',
                    ],
                ]),
                RootFileServices::config()->all()->byHandle('robots-2'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function removesAnAddedFileAndRestoresABuiltInOne(): void
    {
        $config = RootFileServices::config();
        $config->save(new RootFile('appAds', path: 'app-ads.txt'));
        $config->save(new RootFile('robots', path: 'robots.txt', environments: []));

        $this->post('p-seo/root-file-config/delete', ['handle' => 'appAds']);
        $this->post('p-seo/root-file-config/delete', ['handle' => 'robots']);

        static::assertSame(
            [null, ['*']],
            [$config->all()->byHandle('appAds'), $config->all()->byHandle('robots')?->environments],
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
