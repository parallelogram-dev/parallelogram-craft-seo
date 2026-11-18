<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\profiles\Chains;

use function trim;

/**
 * Resolves an element's title, description and image through the cascade:
 * site defaults, then the profile's fallback chains, then the editor's
 * overrides. Titles and descriptions then go through the site's patterns.
 *
 * Without a profile, the title comes from the element's title and the
 * description and image from the site defaults.
 *
 * @api
 */
final readonly class ElementResolver
{
    public function __construct(
        private PatternRendererInterface $patterns,
        private SocialImageSourceInterface $images,
    ) {}

    public function resolve(ElementInput $input): ResolvedElement
    {
        $site     = $input->site;
        $chains   = $input->profile->chains ?? new Chains();
        $fields   = $input->source->fields;
        $element  = $input->source->element;
        $override = $input->overrides;

        $title =
            $override->texts->title
                ?? ChainResolver::text($chains->title, $fields, $site->siteName)
                ?? $site->siteName;

        $description = $override->texts->description
            ?? ChainResolver::text($chains->description, $fields, $site->defaultDescription);

        $imageId = $override->imageId ?? ChainResolver::assetId($chains->image, $fields, $site->defaultImageId);

        return new ResolvedElement(
            $this->apply($site->patterns->title, $element, [
                'title'    => $title,
                'siteName' => $site->siteName,
            ]) ?? $title,
            null === $description
                ? null
                : $this->apply($site->patterns->description, $element, [
                    'description' => $description,
                    'siteName'    => $site->siteName,
                ]) ?? $description,
            null === $imageId ? null : $this->images->image($imageId),
            $override,
            $input->source->links,
        );
    }

    /**
     * @param array<string, string> $variables
     */
    private function apply(string $pattern, ?object $element, array $variables): ?string
    {
        $text = trim($this->patterns->render($pattern, $element, $variables));

        return '' === $text ? null : $text;
    }
}
