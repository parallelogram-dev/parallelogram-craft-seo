<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use Override;
use parallelogram\seo\meta\PatternRendererInterface;

use function strtr;

/**
 * Replaces `{name}` with the named variable and nothing else, like a pattern
 * that only uses the resolver's own variables.
 *
 * @internal
 */
final readonly class PlaceholderPatterns implements PatternRendererInterface
{
    #[Override]
    public function render(string $pattern, ?object $element, array $variables): string
    {
        $pairs = [];

        foreach ($variables as $name => $value) {
            $pairs["{{$name}}"] = $value;
        }

        return strtr($pattern, $pairs);
    }
}
