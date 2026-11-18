<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Renders a title or description pattern such as `{title} | {siteName}`.
 *
 * @api
 */
interface PatternRendererInterface
{
    /**
     * @param array<string, string> $variables Named values, which win over the element's own.
     *
     * @return string The rendered text, or an empty string when the pattern can't be rendered.
     */
    public function render(string $pattern, ?object $element, array $variables): string;
}
