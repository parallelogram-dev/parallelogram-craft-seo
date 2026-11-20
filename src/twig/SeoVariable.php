<?php

declare(strict_types=1);

namespace parallelogram\seo\twig;

use Closure;
use craft\base\ElementInterface;
use craft\elements\Asset;
use InvalidArgumentException;
use JsonException;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaRenderer;
use parallelogram\seo\meta\Page;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\schema\GraphMerger;
use parallelogram\seo\schema\SchemaRenderer;
use parallelogram\seo\tracking\TrackingOutput;
use parallelogram\seo\tracking\TrackingRenderer;
use Twig\Markup;

use function array_keys;
use function is_array;
use function is_int;
use function is_string;

/**
 * The `seo` Twig global. Set values with `seo.set(...)`, add JSON-LD nodes
 * with `seo.schema(...)` and pass a CSP nonce with `seo.nonce(...)` before
 * calling `seo()`; read the resolved meta with `seo.meta()`; output tracking
 * blocks at the end of the body with `seo.trackingBody()`.
 *
 * @api
 */
final class SeoVariable
{
    private string $nonce = '';

    private readonly TemplateOverrides $overrides;

    /**
     * @var list<array<array-key, mixed>>
     */
    private array $schemaNodes = [];

    /**
     * @param Closure(?ElementInterface, TemplateOverrides, list<array<array-key, mixed>>): Page $resolve
     * @param Closure(): ?TrackingOutput $tracking What the current page outputs for tracking, or null where nothing is tracked.
     */
    public function __construct(
        private readonly Closure $resolve,
        private readonly Closure $tracking,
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
        return $this->page($element)->meta;
    }

    /**
     * Sets the CSP nonce given to the tracking scripts, for sites that send
     * a `Content-Security-Policy` with one. Returns an empty string, so it
     * can be used in an output tag.
     */
    public function nonce(string $nonce): string
    {
        $this->nonce = $nonce;

        return '';
    }

    /**
     * Everything `{{ seo() }}` outputs, for the given element or the one the
     * URL matched.
     */
    public function page(?ElementInterface $element = null): Page
    {
        return ($this->resolve)($element, $this->overrides, $this->schemaNodes);
    }

    /**
     * The tags for the document head, as `{{ seo() }}` outputs them: the meta
     * tags, the JSON-LD graph, then, in the live environment, Consent Mode
     * defaults and any vendor snippets.
     *
     * @throws JsonException When a JSON-LD value or consent state can't be written as JSON.
     */
    public function render(?ElementInterface $element = null): string
    {
        $page     = $this->page($element);
        $tracking = ($this->tracking)();
        $html     = MetaRenderer::render($page->meta) . SchemaRenderer::render($page->graph);

        return null === $tracking ? $html : $html . TrackingRenderer::head($tracking, $this->nonce);
    }

    /**
     * Adds a node to the page's JSON-LD graph, or, when its `@id` matches a
     * node already there, merges it into that node (a key set to null removes
     * it). See {@see GraphMerger}. Returns an empty string, so it can be used
     * in an output tag.
     *
     * @param array<array-key, mixed> $node
     */
    public function schema(array $node): string
    {
        $this->schemaNodes[] = $node;

        return '';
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

    /**
     * The tracking markup for the end of the body: ParallelogramJS
     * DeferTracker blocks, or the vendors' no-JavaScript fallbacks. Empty
     * outside the live environment.
     *
     * @throws JsonException When a tracker's config can't be written as JSON.
     */
    public function trackingBody(): Markup
    {
        $tracking = ($this->tracking)();

        return new Markup(null === $tracking ? '' : TrackingRenderer::body($tracking, $this->nonce), 'UTF-8');
    }
}
