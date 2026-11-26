<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\controllers\ImagesController;
use parallelogram\seo\craft\ChosenImages;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * @internal
 */
#[CoversClass(ImagesController::class)]
#[CoversClass(ChosenImages::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Read::class)]
#[Group('integration')]
#[Group('craft')]
final class ImagesControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    /**
     * @return array<array-key, mixed>
     */
    private static function data(mixed $response): array
    {
        return $response instanceof Response ? Read::array($response->data) : [];
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function namesAnImageJustChosenForAList(): void
    {
        $image = $this->makeImage(filename: 'harbour.jpg');
        $data  = self::data($this->post('p-seo/images/describe', ['assetId' => (string) $image->id]));

        static::assertSame([(string) $image->uid, 'Harbour'], [$data['uid'] ?? null, $data['title'] ?? null]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAnImageThatDoesNotExist(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Image not found.');

        $this->post('p-seo/images/describe', ['assetId' => '999999']);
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
