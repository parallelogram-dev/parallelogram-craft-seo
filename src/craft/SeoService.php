<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaBuilder;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\values\SiteValuesRepositoryInterface;
use yii\base\InvalidConfigException;

/**
 * Resolves a page's meta: the site's values, the element's cached meta, the
 * request, and whatever the template set.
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
}
