<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use Override;

/**
 * Overrides nothing, for sites without the SEO field.
 *
 * @api
 */
final readonly class NoOverrides implements OverrideSourceInterface
{
    #[Override]
    public function overridesFor(object $element): OverrideValues
    {
        return new OverrideValues();
    }
}
