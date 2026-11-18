<?php

declare(strict_types=1);

namespace parallelogram\seo\twig;

use Closure;
use craft\base\ElementInterface;
use craft\elements\Asset;
use InvalidArgumentException;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaRenderer;
use parallelogram\seo\meta\TemplateOverrides;

use function array_keys;
use function is_array;
use function is_int;
use function is_string;

/**
 * The `seo` Twig global. Set values with `seo.set(...)` before calling
 * `seo()`; read the resolved meta with `seo.meta()`.
 *
 * @api
 */
final class SeoVariable
{
    private readonly TemplateOverrides $overrides;

    /**
     * @var list<array<array-key, mixed>>
     */
    private array $schemaNodes = [];

    /**
     * @param Closure(?ElementInterface, TemplateOverrides): Meta $resolve
     */
    public function __construct(
        private readonly Closure $resolve,
    ) {
        $this->overrides = new TemplateOverrides();
    }

    /**
     * @throws InvalidArgumentException When a value is neither text, an asset nor null.
     */
    private static function value(mixed $value): int|string|null
    {
        return match (true) {
            $value instanceof Asset             => $value->id,
            null === $value                     => null,
            is_string($value) || is_int($value) => $value,
            default => throw new InvalidArgumentException('seo.set() takes text, an asset or null.'),
        };
    }

    /**
     * The page's meta, for the given element or the one the URL matched.
     */
    public function meta(?ElementInterface $element = null): Meta
    {
        return ($this->resolve)($element, $this->overrides);
    }

    /**
     * The meta tags for the document head: what `{{ seo() }}` outputs.
     */
    public function render(?ElementInterface $element = null): string
    {
        return MetaRenderer::render($this->meta($element));
    }

    /**
     * Adds a JSON-LD node to the page's graph.
     *
     * @param array<array-key, mixed> $node
     */
    public function schema(array $node): string
    {
        $this->schemaNodes[] = $node;

        return '';
    }

    /**
     * The JSON-LD nodes templates have added.
     *
     * @return list<array<array-key, mixed>>
     */
    public function schemaNodes(): array
    {
        return $this->schemaNodes;
    }

    /**
     * Sets one value (`seo.set('title', 'Contact us')`) or several
     * (`seo.set({ title: 'Contact us', image: entry.hero.one() })`).
     * Returns an empty string, so it can be used in an output tag.
     *
     * @param string|array<array-key, mixed> $key
     *
     * @throws InvalidArgumentException When a key is unknown or a value isn't text, an asset or null.
     */
    public function set(string|array $key, mixed $value = null): string
    {
        $values = is_array($key) ? $key : [$key => $value];

        foreach (array_keys($values) as $name) {
            $this->overrides->set((string) $name, self::value($values[$name] ?? null));
        }

        return '';
    }
}
