<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use parallelogram\seo\meta\Meta;

use function array_replace;
use function count;

/**
 * One page's WebPage, BreadcrumbList and main-entity nodes, at
 * `{page}#webpage`, `{page}#breadcrumb` and `{page}#primary`, where
 * `{page}` is the canonical URL.
 *
 * A page type (`AboutPage`, `CollectionPage` and so on) types the WebPage
 * itself, and the profile's mapped properties go on it; any other type is a
 * separate main entity, which the WebPage names as its `mainEntity`.
 * Articles also get a `headline` and the Organization as `publisher`. The
 * breadcrumb is left out when the trail has fewer than two steps.
 *
 * @internal
 */
final readonly class PageNodes
{
    public function __construct(
        private SiteNodes $site,
        private Meta $meta,
        private string $url,
    ) {}

    /**
     * @param list<Crumb> $crumbs
     *
     * @return list<array{'@type': string, position: int, name: string, item: string}>
     */
    private static function items(array $crumbs): array
    {
        $items = [];

        foreach ($crumbs as $index => $crumb) {
            $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb->name, 'item' => $crumb->url];
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function breadcrumb(): ?array
    {
        $crumbs = $this->meta->links->crumbs;

        return (
            count($crumbs) < 2
                ? null
                : [
                    '@type'           => 'BreadcrumbList',
                    '@id'             => "{$this->url}#breadcrumb",
                    'itemListElement' => self::items($crumbs),
                ]
        );
    }

    /**
     * The main entity, or null when there is none or it describes the page
     * itself.
     *
     * @return array<array-key, mixed>|null
     */
    public function primary(?Entity $entity): ?array
    {
        if (null === $entity || SchemaTypes::isPage($entity->type)) {
            return null;
        }

        $article = SchemaTypes::isArticle($entity->type);
        $node    = Nodes::compact([
            '@type'            => $entity->type,
            '@id'              => "{$this->url}#primary",
            'name'             => $entity->name,
            'headline'         => $article ? $entity->name : null,
            'description'      => $entity->description,
            'url'              => $this->url,
            'image'            => Nodes::image($this->meta->openGraph->share->image),
            'publisher'        => $article ? $this->site->publisher() : null,
            'mainEntityOfPage' => Nodes::ref("{$this->url}#webpage"),
        ]);

        return array_replace($node, $entity->properties);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function webPage(?Entity $entity): array
    {
        $isPage = null !== $entity && SchemaTypes::isPage($entity->type);
        $node   = Nodes::compact([
            '@type'              => $isPage ? $entity->type : 'WebPage',
            '@id'                => "{$this->url}#webpage",
            'url'                => $this->url,
            'name'               => $this->meta->title,
            'description'        => $this->meta->description,
            'inLanguage'         => $this->site->site->language,
            'isPartOf'           => Nodes::ref($this->site->id('website')),
            'primaryImageOfPage' => Nodes::image($this->meta->openGraph->share->image),
            'breadcrumb' => count($this->meta->links->crumbs) < 2 ? null : Nodes::ref("{$this->url}#breadcrumb"),
            'mainEntity' => null === $entity || $isPage ? null : Nodes::ref("{$this->url}#primary"),
        ]);

        return $isPage ? array_replace($node, $entity->properties) : $node;
    }
}
