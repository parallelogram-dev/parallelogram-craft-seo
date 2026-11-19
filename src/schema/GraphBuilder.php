<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use parallelogram\seo\meta\Meta;

/**
 * Builds a page's JSON-LD graph, in this order: the site's Organization and
 * WebSite ({@see SiteNodes}), then the WebPage, its BreadcrumbList and the
 * page's main entity ({@see PageNodes}). Nodes link to each other by stable
 * `@id`s. A page without a canonical URL gets only the site's nodes.
 *
 * @api
 */
final readonly class GraphBuilder
{
    public function __construct(
        private GraphSite $site,
    ) {}

    /**
     * @return list<array<array-key, mixed>>
     */
    public function build(Meta $meta, ?Entity $entity): array
    {
        $site  = new SiteNodes($this->site);
        $url   = $meta->links->url ?? '';
        $nodes = [$site->organization(), $site->website()];

        if ('' !== $url) {
            $page  = new PageNodes($site, $meta, $url);
            $nodes = [...$nodes, $page->webPage($entity), $page->breadcrumb(), $page->primary($entity)];
        }

        $graph = [];

        foreach ($nodes as $node) {
            if (null === $node) {
                continue;
            }

            $graph[] = $node;
        }

        return $graph;
    }
}
