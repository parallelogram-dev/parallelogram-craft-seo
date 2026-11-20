<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\controllers\RootFilePagesController;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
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
#[CoversClass(RootFilePagesController::class)]
#[CoversClass(RootFileLookup::class)]
#[Group('integration')]
#[Group('craft')]
final class RootFilePagesControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function editsTheDefaultUntilTheSiteSavesItsOwn(): void
    {
        $default = $this->render($this->get('p-seo/root-file-pages/edit', ['handle' => 'robots']));
        (new DbRootFileBodies())->save(1, handle: 'robots', body: 'Disallow: /saved');
        $saved = $this->render($this->get('p-seo/root-file-pages/edit', ['handle' => 'robots', 'site' => 'default']));

        static::assertSame(
            [true, true, true],
            [
                str_contains($default, 'Sitemap: {{ sitemapUrl }}'),
                str_contains($saved, 'Disallow: /saved'),
                str_contains(
                    $saved,
                    'Use the default',
                ),
            ],
        );
    }

    /**
     * After a failed save, the editor gets back the body they posted.
     *
     * @throws Throwable
     */
    #[Test]
    public function keepsTheBodyAFailedSavePosted(): void
    {
        static::assertStringContainsString(
            'posted body',
            $this->render($this->get('p-seo/root-file-pages/edit', ['handle' => 'ads', 'body' => 'posted body'])),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsEachFileWithItsBodyState(): void
    {
        (new DbRootFileBodies())->save(1, handle: 'ads', body: 'google.com, pub-1, DIRECT');
        (new DbRootFileBodies())->save(1, handle: 'llms', body: '');
        $html = $this->render($this->get('p-seo/root-file-pages/index'));

        static::assertSame(
            [true, true, true, true, true, true],
            [
                str_contains($html, '/.well-known/security.txt'),
                str_contains($html, 'On, using the default text'),
                str_contains($html, 'On, customised'),
                str_contains($html, 'Off: add text to switch it on'),
                str_contains($html, 'Switch on /llms.txt'),
                str_contains($html, 'Android app links'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function opensANewFileWithItsKindsExampleText(): void
    {
        $html = $this->render($this->get('p-seo/root-file-pages/edit', ['handle' => 'ads', 'starter' => 'app-ads']));

        static::assertStringContainsString('# Who may sell ads in your apps', $html);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAFileThatDoesNotExist(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Root file not found.');

        $this->get('p-seo/root-file-pages/edit', ['handle' => 'nothing']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesASiteThatDoesNotExist(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Site not found.');

        $this->get('p-seo/root-file-pages/index', ['site' => 'nowhere']);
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
