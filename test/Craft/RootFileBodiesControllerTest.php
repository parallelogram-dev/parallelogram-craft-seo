<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\web\UrlManager;
use Override;
use parallelogram\seo\controllers\RootFileBodiesController;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * @internal
 */
#[CoversClass(RootFileBodiesController::class)]
#[CoversClass(RootFileLookup::class)]
#[Group('integration')]
#[Group('craft')]
final class RootFileBodiesControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private static function json(mixed $response): mixed
    {
        return $response instanceof Response ? $response->data : null;
    }

    /**
     * @throws Throwable
     */
    private static function urlManager(): UrlManager
    {
        $manager = Craft::$app->getUrlManager();

        return $manager instanceof UrlManager ? $manager : Assert::fail('Craft uses its own URL manager.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function forgetsABodyOnReset(): void
    {
        (new DbRootFileBodies())->save(1, handle: 'robots', body: 'Disallow: /x');

        $this->post('p-seo/root-file-bodies/save', ['siteId' => '1', 'handle' => 'robots', 'reset' => '1']);

        static::assertNull((new DbRootFileBodies())->find(1, handle: 'robots'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsABodyThatFailsToRenderUnsaved(): void
    {
        $failed = null === $this->post('p-seo/root-file-bodies/save', [
            'siteId' => '1',
            'handle' => 'ads',
            'body'   => '{% if %}',
        ]);

        static::assertSame(
            [true, null, '{% if %}'],
            [
                $failed,
                (new DbRootFileBodies())->find(1, handle: 'ads'),
                self::urlManager()->getRouteParams()['body'] ?? null,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function needsTextToSwitchOnAFileWithoutADefault(): void
    {
        $bodies = new DbRootFileBodies();
        $bodies->save(1, handle: 'security', body: '');

        static::assertSame(
            [null, ''],
            [
                $this->post('p-seo/root-file-bodies/switch', ['siteId' => '1', 'handle' => 'security', 'on' => '1']),
                $bodies->find(1, handle: 'security'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function previewsABody(): void
    {
        static::assertSame(
            ['output' => 'Hello IF'],
            self::json($this->post('p-seo/root-file-bodies/preview', [
                'siteId' => '1',
                'body'   => 'Hello {{ "if"|upper }}',
            ])),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function previewsTheErrorABodyFailsWith(): void
    {
        $data = Read::array(self::json($this->post('p-seo/root-file-bodies/preview', [
            'siteId' => '1',
            'body'   => '{% include "x" %}',
        ])));

        static::assertStringStartsWith('Tag "include" is not allowed', Read::string($data['error'] ?? null));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesASiteThatDoesNotExist(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->post('p-seo/root-file-bodies/save', ['siteId' => '999', 'handle' => 'ads', 'body' => '']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesABodyThatRenders(): void
    {
        $this->post('p-seo/root-file-bodies/save', [
            'siteId' => '1',
            'handle' => 'ads',
            'body'   => 'google.com, pub-1, DIRECT',
        ]);

        static::assertSame('google.com, pub-1, DIRECT', (new DbRootFileBodies())->find(1, handle: 'ads'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function switchesAFileOffAndBackToItsDefault(): void
    {
        $bodies = new DbRootFileBodies();
        $bodies->save(1, handle: 'robots', body: 'Disallow: /x');

        $this->post('p-seo/root-file-bodies/switch', ['siteId' => '1', 'handle' => 'robots', 'on' => '']);
        $off = $bodies->find(1, handle: 'robots');
        $this->post('p-seo/root-file-bodies/switch', ['siteId' => '1', 'handle' => 'robots', 'on' => '1']);

        static::assertSame(['', null], [$off, $bodies->find(1, handle: 'robots')]);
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
        self::urlManager()->setRouteParams([], merge: false);
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
