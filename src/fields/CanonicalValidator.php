<?php

declare(strict_types=1);

namespace parallelogram\seo\fields;

use Craft;
use Override;
use parallelogram\seo\meta\OverrideData;
use parallelogram\seo\meta\OverrideValues;
use yii\validators\Validator;

/**
 * Checks that an SEO field's canonical override is an absolute http(s) URL.
 *
 * @internal
 */
final class CanonicalValidator extends Validator
{
    /**
     * @return array{string, array<string, mixed>}|null
     */
    #[Override]
    protected function validateValue($value): ?array
    {
        if ($value instanceof OverrideValues && ! OverrideData::canonicalIsValid($value->canonical)) {
            return [Craft::t('p-seo', message: 'The canonical URL must be an absolute http or https URL.'), []];
        }

        return null;
    }
}
