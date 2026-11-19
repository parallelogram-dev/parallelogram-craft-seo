<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\helpers\FileHelper;
use Override;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\rootfiles\RootFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\NotFoundHttpException;

use function file_put_contents;
use function mkdir;
use function sys_get_temp_dir;
use function uniqid;

/**
 * Nothing here renders control panel pages, which need the real web root
 * for their resources, so the web root alias can point elsewhere.
 *
 * @internal
 */
#[CoversClass(RootFileLookup::class)]
#[Group('integration')]
#[Group('craft')]
final class RootFileLookupTest extends TestCase
{
    private string $folder = '';

    private string|false $webroot = false;

    #[Test]
    public function findsAFileInTheWebRootThatIsServedInstead(): void
    {
        file_put_contents("{$this->folder}/robots.txt", data: 'Physical');
        Craft::setAlias('@webroot', $this->folder);

        static::assertSame(
            [true, false],
            [
                RootFileLookup::isShadowed(new RootFile('robots', path: 'robots.txt')),
                RootFileLookup::isShadowed(new RootFile('ads', path: 'ads.txt')),
            ],
        );
    }

    #[Test]
    public function looksForNoFileWithoutAWebRoot(): void
    {
        Craft::setAlias('@webroot', path: null);

        static::assertFalse(RootFileLookup::isShadowed(new RootFile('robots', path: 'robots.txt')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesASiteIdThatDoesNotExist(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Site not found.');

        RootFileLookup::siteById('999');
    }

    #[Override]
    protected function setUp(): void
    {
        $this->webroot = Craft::getAlias('@webroot', throwException: false);
        $this->folder  = sys_get_temp_dir() . '/' . uniqid('p-seo-webroot-', more_entropy: true);
        mkdir($this->folder);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Craft::setAlias('@webroot', false === $this->webroot ? null : $this->webroot);
        FileHelper::removeDirectory($this->folder);
    }
}
