<?php

declare(strict_types=1);

namespace parallelogram\seo\twig;

use Override;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFunction;

/**
 * Adds `{{ seo() }}` and the `seo` global to Twig.
 *
 * @internal
 */
final class SeoExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly SeoVariable $variable,
    ) {}

    /**
     * @return list<TwigFunction>
     */
    #[Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('seo', $this->variable->render(...), ['is_safe' => ['html']])];
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function getGlobals(): array
    {
        return ['seo' => $this->variable];
    }
}
