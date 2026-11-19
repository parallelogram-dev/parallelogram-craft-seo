<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use function rtrim;

/**
 * A site's Organization and WebSite nodes, at `{site}/#organization` and
 * `{site}/#website`. The organisation is named by its identity name or, when
 * that is blank, the site name; with neither, there is no Organization node
 * and nothing refers to one. The WebSite offers a SearchAction when the
 * identity's search URL says where the query goes.
 *
 * @internal
 */
final readonly class SiteNodes
{
    public function __construct(
        public GraphSite $site,
    ) {}

    /**
     * The node's `@id` within the site, e.g. `https://example.com/#website`.
     */
    public function id(string $fragment): string
    {
        return rtrim($this->site->url, characters: '/') . "/#{$fragment}";
    }

    /**
     * @return array<string, mixed>|null
     */
    public function organization(): ?array
    {
        $identity = $this->site->identity;

        return (
            '' === $this->organizationName()
                ? null
                : Nodes::compact([
                    '@type'  => $identity->type,
                    '@id'    => $this->id('organization'),
                    'name'   => $this->organizationName(),
                    'url'    => $this->site->url,
                    'logo'   => Nodes::image($this->site->logo),
                    'sameAs' => $identity->sameAs,
                ])
        );
    }

    /**
     * A reference to the Organization, or null when there is none.
     *
     * @return array{'@id': string}|null
     */
    public function publisher(): ?array
    {
        return '' === $this->organizationName() ? null : Nodes::ref($this->id('organization'));
    }

    /**
     * @return array<string, mixed>
     */
    public function website(): array
    {
        $identity = $this->site->identity;

        return Nodes::compact([
            '@type'           => 'WebSite',
            '@id'             => $this->id('website'),
            'url'             => $this->site->url,
            'name'            => $this->site->name,
            'inLanguage'      => $this->site->language,
            'publisher'       => $this->publisher(),
            'potentialAction' => $identity->hasSearch()
                ? [
                    '@type'       => 'SearchAction',
                    'target'      => ['@type' => 'EntryPoint', 'urlTemplate' => $identity->searchUrl],
                    'query-input' => 'required name=search_term_string',
                ]
                : null,
        ]);
    }

    private function organizationName(): string
    {
        $identity = $this->site->identity;

        return '' === $identity->name ? $this->site->name : $identity->name;
    }
}
