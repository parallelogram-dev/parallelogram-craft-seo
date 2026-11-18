<?php

declare(strict_types=1);

namespace parallelogram\seo\fields;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\elements\Asset;
use craft\helpers\Json;
use craft\models\GqlSchema;
use craft\web\View;
use Override;
use parallelogram\seo\craft\PreviewElements;
use parallelogram\seo\meta\OverrideData;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\support\Read;
use parallelogram\seo\web\assets\field\FieldAsset;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\db\Schema;

use function assert;
use function is_string;

/**
 * The SEO field: what an editor overrides for one element (titles,
 * descriptions, sharing image, robots, sitemap exclusion and canonical URL),
 * with a preview of the page's search result and social card as the page
 * will output them.
 *
 * It's translatable per site unless the field's settings say otherwise.
 * GraphQL support is planned for v1.1, so the field is left out of GraphQL
 * schemas until then. Its values aren't added to the search index.
 *
 * @api
 */
final class SeoField extends Field
{
    /**
     * Translatable per site, unless the field's settings say otherwise.
     */
    public string $translationMethod = self::TRANSLATION_METHOD_SITE;

    #[Override]
    public static function dbType(): string
    {
        return Schema::TYPE_JSON;
    }

    #[Override]
    public static function displayName(): string
    {
        return Craft::t('p-seo', message: 'SEO');
    }

    #[Override]
    public static function icon(): string
    {
        return 'magnifying-glass';
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function getElementValidationRules(): array
    {
        return [CanonicalValidator::class];
    }

    #[Override]
    public function includeInGqlSchema(GqlSchema $schema): bool
    {
        return false;
    }

    #[Override]
    public function isValueEmpty(mixed $value, ElementInterface $element): bool
    {
        return OverrideData::isEmpty($this->normalizeValue($value, $element));
    }

    #[Override]
    public function normalizeValue(mixed $value, ?ElementInterface $element): OverrideValues
    {
        if ($value instanceof OverrideValues) {
            return $value;
        }

        return OverrideData::fromArray(Read::array(is_string($value) ? Json::decodeIfJson($value) : $value));
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function serializeValue(mixed $value, ?ElementInterface $element): array
    {
        return OverrideData::toArray($this->normalizeValue($value, $element));
    }

    #[Override]
    public function useFieldset(): bool
    {
        return true;
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException When the asset bundle can't be registered.
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError When the input template is broken.
     */
    #[Override]
    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view, in console requests too.");
        $id     = $this->getInputId();
        $values = $this->normalizeValue($value, $element);

        $view->registerAssetBundle(FieldAsset::class);

        return $view->renderTemplate('p-seo/_field/input', [
            'field'        => $this,
            'id'           => $id,
            'namespacedId' => $view->namespaceInputId($id),
            'values'       => $values,
            'image'        => null === $values->imageId
                ? null
                : Asset::find()->id($values->imageId)->status(null)->one(),
            'element'      => $element,
            'attributes'   => null === $element ? [] : PreviewElements::attributesOf($element),
        ]);
    }
}
