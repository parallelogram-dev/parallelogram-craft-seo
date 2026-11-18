<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Closure;
use craft\web\View;
use Override;
use parallelogram\seo\meta\PatternRendererInterface;
use Throwable;

/**
 * Renders patterns with Craft's object templates, the same syntax as entry
 * title formats. A pattern that can't be rendered gives an empty string and
 * a warning, so the resolver falls back to the unpatterned text.
 *
 * @internal
 */
final readonly class ObjectTemplatePatterns implements PatternRendererInterface
{
    /**
     * @param Closure(string): void $warn
     */
    public function __construct(
        private View $view,
        private Closure $warn,
    ) {}

    #[Override]
    public function render(string $pattern, ?object $element, array $variables): string
    {
        try {
            return $this->view->renderObjectTemplate($pattern, $element, $variables);
        } catch (Throwable $exception) {
            ($this->warn)("The SEO pattern “{$pattern}” couldn't be rendered: {$exception->getMessage()}");

            return '';
        }
    }
}
