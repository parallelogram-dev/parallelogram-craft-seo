<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\base\Field;
use craft\elements\Entry;
use craft\models\GqlSchema;
use craft\web\View;
use Override;
use parallelogram\seo\craft\PreviewElements;
use parallelogram\seo\fields\CanonicalValidator;
use parallelogram\seo\fields\SeoField;
use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\Texts;
use parallelogram\seo\Plugin;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\test\Trait\UsesSeoFieldTrait;
use parallelogram\seo\web\assets\field\FieldAsset;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_key_exists;
use function in_array;
use function str_contains;

/**
 * The SEO field type in the sandbox site: its values, validation, search
 * keywords and input.
 *
 * @internal
 */
#[CoversClass(SeoField::class)]
#[CoversClass(FieldAsset::class)]
#[CoversClass(CanonicalValidator::class)]
#[CoversClass(PreviewElements::class)]
#[CoversClass(Plugin::class)]
#[Group('integration')]
#[Group('craft')]
final class SeoFieldTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;
    use UsesSeoFieldTrait;

    private static function webView(): View
    {
        $view = Craft::$app->getView();

        return $view instanceof View ? $view : Assert::fail('The suite needs a web view.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function describesItselfToCraft(): void
    {
        static::assertSame(
            ['SEO', 'magnifying-glass', 'json', true, false, true],
            [
                SeoField::displayName(),
                SeoField::icon(),
                SeoField::dbType(),
                (new SeoField())->useFieldset(),
                (new SeoField())->includeInGqlSchema(new GqlSchema()),
                in_array(SeoField::class, Craft::$app->getFields()->getAllFieldTypes(), strict: true),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsAValidCanonicalOverride(): void
    {
        $handle = $this->addSeoField()->handle;
        $page   = $this->makePage();
        $page->setFieldValue((string) $handle, ['canonical' => 'https://example.com/original']);

        static::assertTrue(Craft::$app->getElements()->saveElement($page));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsStoredPostedAndEncodedValues(): void
    {
        $field  = new SeoField();
        $values = new OverrideValues(new Texts('Church House'), indexing: new Indexing(noindex: true));

        static::assertEquals(
            [$values, $values, $values, new OverrideValues()],
            [
                $field->normalizeValue($values, element: null),
                $field->normalizeValue(['title' => 'Church House', 'noindex' => '1'], element: null),
                $field->normalizeValue('{"title":"Church House","noindex":true}', element: null),
                $field->normalizeValue(null, element: null),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesARelativeCanonicalOverride(): void
    {
        $handle = (string) $this->addSeoField()->handle;
        $page   = $this->makePage();
        $page->setFieldValue($handle, ['canonical' => '/somewhere-else']);
        $page->setScenario(Entry::SCENARIO_LIVE);

        static::assertSame(
            [false, ['The canonical URL must be an absolute http or https URL.']],
            [Craft::$app->getElements()->saveElement($page), $page->getErrors($handle)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersItsInputWithAPreviewForAnElement(): void
    {
        $field         = $this->addSeoField();
        $image         = $this->makeImage();
        $page          = $this->makePage();
        $html          = $field->getInputHtml(new OverrideValues(imageId: $image->id), $page);
        $registered    = array_key_exists(FieldAsset::class, self::webView()->assetBundles);
        $hasPreview    = str_contains($html, 'data-p-seo-preview');
        $namesTheEntry = str_contains($html, "data-element-id=\"{$page->id}\"");
        $showsImage    = str_contains($html, "data-id=\"{$image->id}\"");

        static::assertSame([true, true, true, true], [$registered, $hasPreview, $namesTheEntry, $showsImage]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersItsInputWithoutAPreviewWithoutAnElement(): void
    {
        $html = (new SeoField(['handle' => 'seo']))->getInputHtml(
            value: null,
            element: null,
        );

        static::assertSame([false, true], [
            str_contains($html, 'data-p-seo-preview'),
            str_contains($html, 'name="seo[title]"'),
        ]);
    }

    #[Test]
    public function savesItsValuesAsStoredData(): void
    {
        static::assertSame(
            [
                'title'              => 'Church House',
                'description'        => null,
                'ogTitle'            => null,
                'ogDescription'      => null,
                'image'              => 7,
                'noindex'            => false,
                'nofollow'           => true,
                'excludeFromSitemap' => false,
                'canonical'          => null,
            ],
            (new SeoField())->serializeValue(
                new OverrideValues(new Texts('Church House'), 7, new Indexing(nofollow: true)),
                element: null,
            ),
        );
    }

    #[Test]
    public function translatesPerSiteUnlessConfiguredOtherwise(): void
    {
        static::assertSame(
            [Field::TRANSLATION_METHOD_SITE, Field::TRANSLATION_METHOD_NONE],
            [
                (new SeoField())->translationMethod,
                (new SeoField(['translationMethod' => Field::TRANSLATION_METHOD_NONE]))->translationMethod,
            ],
        );
    }

    #[Test]
    public function treatsAFieldWithNothingOverriddenAsEmpty(): void
    {
        $field = new SeoField();

        static::assertSame(
            [true, true, false],
            [
                $field->isValueEmpty(null, new Entry()),
                $field->isValueEmpty(new OverrideValues(), new Entry()),
                $field->isValueEmpty(['title' => 'Church House'], new Entry()),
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
        $this->removeSeoFields();
        $this->tearDownCraft();
    }
}
