<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\helpers\ArrayHelper;
use Override;
use parallelogram\seo\fields\SeoField;
use parallelogram\seo\meta\OverrideSourceInterface;
use parallelogram\seo\meta\OverrideValues;

/**
 * Reads an element's overrides from its SEO field. When a layout has more
 * than one SEO field, the first one in the layout is used and the others are
 * ignored. Elements without one override nothing.
 *
 * @internal
 */
final readonly class FieldOverrides implements OverrideSourceInterface
{
    #[Override]
    public function overridesFor(object $element): OverrideValues
    {
        if (! $element instanceof ElementInterface) {
            return new OverrideValues();
        }

        foreach ($element->getFieldLayout()?->getCustomFields() ?? [] as $field) {
            if ($field instanceof SeoField) {
                return $field->normalizeValue(ArrayHelper::getValue($element, (string) $field->handle), $element);
            }
        }

        return new OverrideValues();
    }
}
