<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\controllers\RootFileConfigController;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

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
