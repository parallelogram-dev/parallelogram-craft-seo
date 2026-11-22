<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\models\Site;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaBuilder;
use parallelogram\seo\meta\Page;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\ResolvedElement;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\SiteValuesRepositoryInterface;
use yii\base\InvalidConfigException;

/**
 * Resolves a page's meta and JSON-LD: the site's values, the element's
 * cached meta, the request, and whatever the template set.
 *
 * GraphQL support (planned for v1.1) can call this service directly.
 *
 * @api
 */
final readonly class SeoService
{
    public function __construct(
        private SiteValuesRepositoryInterface $values,
        private ResolvedElements $elements,
        private MetaBuilder $builder,
        private Logos $logos,
    ) {}

    /**
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function meta(?ElementInterface $element, int $siteId, PageContext $page, TemplateOverrides $template): Meta
    {
        $values = $this->values->forSite($siteId);

        return $this->builder->build($this->elements->resolve($element, $values), $values, $page, $template);
    }

    /**
     * Resolves everything `{{ seo() }}` outputs for a page: its meta and its
     * JSON-LD graph, with the template's nodes merged in.
     *
     * @param list<array<array-key, mixed>> $nodes Nodes the template added with `seo.schema(...)`.
     *
     * @throws InvalidConfigException When the element's profile keys or the logo's URL can't be read.
     */
    public function page(
        ?ElementInterface $element,
        Site $site,
        PageContext $page,
        TemplateOverrides $template,
        array $nodes = [],
    ): Page {
        $values   = $this->values->forSite((int) $site->id);
        $resolved = $this->elements->resolve($element, $values);
        $meta     = $this->builder->build($resolved, $values, $page, $template);

        return new Page(
            $meta,
            Graphs::graph(
                Graphs::site($site, $values, $this->logos),
                $meta,
                $resolved->facts->entity,
                $element,
                $nodes,
            ),
        );
    }

    /**
     * Resolves an element's meta as it stands in the editor, unsaved changes
     * included, without the cache and without a template's overrides.
     *
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function preview(ElementInterface $element, int $siteId, PageContext $page): Meta
    {
        $values = $this->values->forSite($siteId);

        return $this->builder->build(
            $this->elements->fresh($element, $values),
            $values,
            $page,
            new TemplateOverrides(),
        );
    }

    /**
     * An element's cached meta for a site, before the request and any
     * template's overrides, as llms.txt lists it.
     *
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function resolved(ElementInterface $element, int $siteId): ResolvedElement
    {
        return $this->elements->resolve($element, $this->values->forSite($siteId));
    }

    /**
     * An element's meta under a profile that may not be saved yet, for the
     * profile editor's live sample. The element's own SEO field is left out.
     *
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function sample(ElementInterface $element, int $siteId, Profile $profile, PageContext $page): Meta
    {
        $values = $this->values->forSite($siteId);

        return $this->builder->build(
            $this->elements->sample($element, $values, $profile),
            $values,
            $page,
            new TemplateOverrides(),
        );
    }

    /**
     * The site's trackers and consent defaults.
     */
    public function tracking(int $siteId): Tracking
    {
        return $this->values->forSite($siteId)->tracking;
    }
}
