<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Trait;

use Craft;
use craft\base\FieldLayoutElement;
use craft\fieldlayoutelements\CustomField;
use craft\models\EntryType;
use craft\models\FieldLayoutTab;
use parallelogram\seo\fields\SeoField;
use Throwable;
use yii\base\Exception;

use function implode;

/**
 * For tests that need the SEO field on the sandbox's Page entry type. Fields
 * and layouts live in project config, which a rolled-back transaction doesn't
 * undo, so {@see removeSeoFields()} deletes the fields and restores the
 * layout. Call it from tearDown(), before the transaction is rolled back.
 *
 * @internal
 */
trait UsesSeoFieldTrait
{
    /**
     * @var array<array-key, FieldLayoutElement>|null
     */
    private ?array $originalLayoutElements = null;

    /**
     * @var list<SeoField>
     */
    private array $seoFields = [];

    /**
     * @throws Exception
     */
    private static function firstTab(EntryType $type): FieldLayoutTab
    {
        return $type->getFieldLayout()->getTabs()[0] ?? throw new Exception('The Page entry type has no tabs.');
    }

    /**
     * @throws Exception
     */
    private static function pageType(): EntryType
    {
        return (
            Craft::$app->getEntries()->getEntryTypeByHandle('page') ?? throw new Exception(
                'The sandbox has no Page entry type.',
            )
        );
    }

    /**
     * Entries find their type through their section, which keeps its own
     * copies of its entry types, so it needs the saved ones.
     *
     * @throws Exception
     */
    private static function refreshPagesSection(): void
    {
        $entries = Craft::$app->getEntries();
        $section = $entries->getSectionByHandle('pages') ?? throw new Exception('The sandbox has no Pages section.');

        $entries->refreshEntryTypes();
        $section->setEntryTypes($entries->getEntryTypesBySectionId((int) $section->id));
    }

    /**
     * Adds an SEO field to the end of the Page entry type's first tab.
     *
     * @throws Exception When the field or entry type can't be saved.
     * @throws Throwable
     */
    protected function addSeoField(string $handle = 'seo'): SeoField
    {
        $field = new SeoField(['name' => "SEO {$handle}", 'handle' => $handle]);

        if (! Craft::$app->getFields()->saveField($field)) {
            throw new Exception('The SEO field could not be saved: ' . implode(' ', $field->getFirstErrors()));
        }

        $this->seoFields[] = $field;
        $type              = self::pageType();
        $tab               = self::firstTab($type);

        $this->originalLayoutElements ??= $tab->getElements();
        $tab->setElements([...$tab->getElements(), new CustomField($field)]);

        if (! Craft::$app->getEntries()->saveEntryType($type)) {
            throw new Exception('The Page entry type could not be saved: ' . implode(' ', $type->getFirstErrors()));
        }

        self::refreshPagesSection();

        return $field;
    }

    /**
     * @throws Throwable
     */
    protected function removeSeoFields(): void
    {
        if (null !== $this->originalLayoutElements) {
            $type = self::pageType();
            self::firstTab($type)->setElements($this->originalLayoutElements);
            Craft::$app->getEntries()->saveEntryType($type);
            self::refreshPagesSection();
        }

        foreach ($this->seoFields as $field) {
            Craft::$app->getFields()->deleteField($field);
        }

        $this->seoFields              = [];
        $this->originalLayoutElements = null;
    }
}
