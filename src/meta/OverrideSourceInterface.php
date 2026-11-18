<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Finds an element's editor overrides. The SEO field provides them; until an
 * element has one, nothing is overridden.
 *
 * @api
 */
interface OverrideSourceInterface
{
    public function overridesFor(object $element): OverrideValues;
}
