<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\elements\Entry;
use Override;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\FieldOverrides;
use parallelogram\seo\craft\Services;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\meta\Texts;
use parallelogram\seo\models\Settings;
use parallelogram\seo\test\TestAsset\Fake\FieldsElement;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\test\Trait\UsesSeoFieldTrait;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

/**
 * Reading editors' overrides from the SEO field on the sandbox's pages, and
 * the resolved meta following them when a page is saved.
 *
 * @internal
 */
#[CoversClass(FieldOverrides::class)]
#[CoversClass(Services::class)]
#[Group('integration')]
#[Group('craft')]
final class FieldOverridesTest extends TestCase
{
    use UsesCraftAppTrait;
    use UsesSeoFieldTrait;

    /**
     * @throws Throwable
     */
    private static function title(Entry $page): string
    {
        $settings           = new Settings();
        $settings->xDefault = false;

        return Services::seo($settings)->meta(
            $page,
            siteId: 1,
            page: new PageContext(new PageRequest('http://localhost/church-house')),
            template: new TemplateOverrides(),
        )->title;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function overridesNothingWithoutAnSeoField(): void
    {
        $overrides = new FieldOverrides();

        static::assertEquals(
            [new OverrideValues(), new OverrideValues(), new OverrideValues()],
            [
                $overrides->overridesFor(new stdClass()),
                $overrides->overridesFor(new FieldsElement()),
                $overrides->overridesFor($this->makePage()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsAPagesSeoField(): void
    {
        $this->addSeoField();
        $page = $this->makePage();
        $page->setFieldValue('seo', ['title' => 'Church House', 'ogTitle' => 'Shared']);

        static::assertEquals(
            new OverrideValues(new Texts('Church House', ogTitle: 'Shared')),
            (new FieldOverrides())->overridesFor($page),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function resolvesSavedOverridesInsteadOfTheCachedMeta(): void
    {
        $this->addSeoField();
        $page   = $this->makePage();
        $before = self::title($page);
        $page->setFieldValue('seo', ['title' => 'Church House']);
        Craft::$app->getElements()->saveElement($page);

        static::assertSame(['IF | IF', 'Church House | IF'], [$before, self::title($page)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheFirstSeoFieldInTheLayout(): void
    {
        $this->addSeoField();
        $this->addSeoField('seoAgain');
        $page = $this->makePage();
        $page->setFieldValue('seo', ['title' => 'First']);
        $page->setFieldValue('seoAgain', ['title' => 'Second']);

        static::assertSame('First', (new FieldOverrides())->overridesFor($page)->texts->title);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->removeSeoFields();
        $this->tearDownCraft();
    }
}
