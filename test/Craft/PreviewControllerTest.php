<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\elements\Entry;
use craft\events\AuthorizationCheckEvent;
use craft\services\Elements;
use Override;
use parallelogram\seo\controllers\PreviewController;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\FieldPreview;
use parallelogram\seo\craft\PreviewElements;
use parallelogram\seo\craft\ResolvedElements;
use parallelogram\seo\craft\SeoService;
use parallelogram\seo\meta\Preview;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\test\Trait\UsesSeoFieldTrait;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;
use yii\base\Event;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

use function is_array;
use function json_encode;

/**
 * The SEO field's live preview, posted as the field's script posts it.
 *
 * @internal
 */
#[CoversClass(PreviewController::class)]
#[CoversClass(PreviewElements::class)]
#[CoversClass(SeoService::class)]
#[CoversClass(ResolvedElements::class)]
#[CoversClass(FieldPreview::class)]
#[Group('integration')]
#[Group('craft')]
final class PreviewControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;
    use UsesSeoFieldTrait;

    public static function refuseViewing(AuthorizationCheckEvent $event): void
    {
        $event->authorized = false;
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function unknownElementProvider(): array
    {
        return [
            'no element type'         => [[]],
            'not an element type'     => [['elementType' => stdClass::class]],
            'an element that is gone' => [['elementType' => Entry::class, 'elementId' => '999999999', 'siteId' => '1']],
        ];
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function data(mixed $response): array
    {
        return $response instanceof Response && is_array($response->data) ? $response->data : [];
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function previewsADraftWithTheEditorsUnsavedValues(): void
    {
        $this->addSeoField();
        $draft = Craft::$app->getDrafts()->createDraft($this->makePage());

        $preview = $this->preview([
            'elementType' => Entry::class,
            'elementId'   => (string) $draft->id,
            'siteId'      => '1',
            'fields'      => ['seo' => ['title' => 'Typed but not saved', 'noindex' => '1']],
        ]);

        static::assertSame(
            ['Typed but not saved | IF', 'http://localhost/', 'noindex, follow', Preview::OK],
            [
                $preview['title'] ?? null,
                $preview['url'] ?? null,
                $preview['robots'] ?? null,
                $preview['titleState'] ?? null,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function previewsANewEntryFromItsSectionAndType(): void
    {
        $this->addSeoField();
        $page = $this->makePage();

        $preview = $this->preview([
            'elementType'       => Entry::class,
            'siteId'            => '1',
            'elementAttributes' => (string) json_encode([
                'sectionId' => $page->sectionId,
                'typeId'    => $page->typeId,
                'groupId'   => 3,
            ]),
            'title'             => 'A new page',
            'slug'              => 'a-new-page',
            'fields'            => ['seo' => ['description' => 'Not saved yet.']],
        ]);

        static::assertSame(
            ['A new page | IF', 'Not saved yet.', 'http://localhost/'],
            [$preview['title'] ?? null, $preview['description'] ?? null, $preview['url'] ?? null],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesElementsTheUserCannotView(): void
    {
        $page = $this->makePage();
        Event::on(Elements::class, Elements::EVENT_AUTHORIZE_VIEW, [self::class, 'refuseViewing']);

        try {
            $this->expectException(ForbiddenHttpException::class);
            $this->expectExceptionMessage('You can’t view this element.');
            $this->preview(['elementType' => Entry::class, 'elementId' => (string) $page->id, 'siteId' => '1']);
        } finally {
            Event::off(Elements::class, Elements::EVENT_AUTHORIZE_VIEW, [self::class, 'refuseViewing']);
        }
    }

    /**
     * @param array<string, mixed> $body
     *
     * @throws Throwable
     */
    #[Test]
    #[DataProvider('unknownElementProvider')]
    public function rejectsPostsWithoutAKnownElement(array $body): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('No such element.');

        $this->preview($body);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));
        $this->setUpCpRequest();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCpRequest();
        $this->removeSeoFields();
        $this->tearDownCraft();
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<array-key, mixed>
     *
     * @throws Throwable
     */
    private function preview(array $body): array
    {
        return self::data($this->post('p-seo/preview/index', $body));
    }
}
