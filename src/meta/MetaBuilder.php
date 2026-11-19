<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\values\SiteValues;

use function is_int;
use function is_string;
use function str_replace;

/**
 * Combines an element's resolved meta with the request and anything the
 * template set, in that order of precedence (template last).
 *
 * The canonical URL is the element's URL with only the allowed query
 * parameters, except on later pages of a paginated listing, which are
 * canonical to themselves. Outside the live environment robots is always
 * `noindex, nofollow`, even when a template sets it. An error page is
 * `noindex` and has no canonical URL.
 *
 * The sharing title is, in order: the template's `ogTitle`, the editor's
 * Open Graph title, the template's `title`, then the element's title before
 * the site's pattern. `og:site_name` already names the site.
 *
 * @api
 */
final readonly class MetaBuilder
{
    public function __construct(
        private SocialImageSourceInterface $images,
    ) {}

    public function build(
        ResolvedElement $element,
        SiteValues $site,
        PageContext $page,
        TemplateOverrides $template,
    ): Meta {
        $overrides   = $element->overrides;
        $request     = $page->request;
        $title       = $template->text('title') ?? $element->title;
        $description = $template->text('description') ?? $element->description;
        $links       = $element->facts->links;
        $base        = null !== $links->url && $request->pageNum <= 1 ? $links->url : $request->url;

        return new Meta(
            $title,
            $description,
            match (true) {
                ! $page->live => Robots::NOT_LIVE,
                $page->error  => Robots::ERROR,
                default       => $template->text('robots') ?? Robots::live($overrides->indexing),
            },
            new Links(
                $page->error
                    ? null
                    : $template->text('canonical')
                    ?? $overrides->canonical
                    ?? CanonicalUrl::build($base, $request->query, $page->canonicalParams),
                $links->alternates,
                $links->crumbs,
            ),
            new OpenGraph(
                $template->text('ogType') ?? 'website',
                $site->siteName,
                str_replace(
                    search: '-',
                    replace: '_',
                    subject: $page->language,
                ),
                new Share(
                    $template->text('ogTitle')
                    ?? $overrides->texts->ogTitle
                    ?? $template->text('title')
                    ?? $element->facts->plainTitle
                    ?? $title,
                    $template->text('ogDescription') ?? $overrides->texts->ogDescription ?? $description,
                    $this->image($template->image(), $element->image),
                ),
            ),
        );
    }

    private function image(int|string|null $chosen, ?SocialImage $resolved): ?SocialImage
    {
        return match (true) {
            is_int($chosen)    => $this->images->image($chosen),
            is_string($chosen) => new SocialImage($chosen),
            default            => $resolved,
        };
    }
}
