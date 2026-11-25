<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\profiles\Chains;
use parallelogram\seo\schema\Entity;
use parallelogram\seo\schema\EntityResolver;

use function trim;

/**
 * Resolves an element's title, description and image through the cascade:
 * site defaults, then the profile's fallback chains, then the editor's
 * overrides. Titles and descriptions then go through the site's patterns,
 * except a title that fell back to the site name, which is used as it is
 * (a pattern ending in the site name would repeat it). Descriptions are
 * resolved by {@see Descriptions}, which shortens those from fallbacks.
 *
 * Without a profile, the title comes from the element's title and the
 * description and image from the site defaults. When the profile names a
 * schema type, the element's main entity is resolved too, named by the
 * title chain before any override or pattern.
 *
 * @api
 */
final readonly class ElementResolver
{
    public function __construct(
        private PatternRendererInterface $patterns,
        private SocialImageSourceInterface $images,
        private int $descriptionLimit = 155,
    ) {}

    public function resolve(ElementInput $input): ResolvedElement
    {
        $site     = $input->site;
        $chains   = $input->profile->chains ?? new Chains();
        $fields   = $input->source->fields;
        $element  = $input->source->element;
        $override = $input->overrides;

        $name  = ChainResolver::text($chains->title, $fields, $site->siteName);
        $title = $override->texts->title ?? $name ?? $site->siteName;

        $description = (new Descriptions($this->patterns, $this->descriptionLimit))->resolve($input);

        $image = $this->image(
            null === $override->imageId ? [] : [$override->imageId],
            ChainResolver::assetIds($chains->image, $fields, $site->defaults->imageId),
        );

        return new ResolvedElement(
            null === $override->texts->title && null === $name
                ? $title
                : $this->apply($site->patterns->title, $element, [
                    'title'    => $title,
                    'siteName' => $site->siteName,
                ]) ?? $title,
            $description->text,
            $image,
            $override,
            new ElementFacts(
                $input->source->links,
                $this->entity($input, $name ?? $title, $description->entity),
                $title,
            ),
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

    /**
     * The main entity, when the profile names a schema type.
     */
    private function entity(ElementInput $input, string $name, ?string $description): ?Entity
    {
        $mapping = $input->profile?->schema;

        return null === $mapping
            ? null
            : new Entity(
                $mapping->type,
                $name,
                $description,
                (new EntityResolver($input->source->fields))->properties($mapping),
            );
    }

    /**
     * The first asset that makes a sharing image: the editor's choice, then
     * the chain's steps in turn, passing over files that can't be shared.
     *
     * @param list<int> $override
     * @param list<int> $chain
     */
    private function image(array $override, array $chain): ?SocialImage
    {
        foreach ([...$override, ...$chain] as $assetId) {
            $image = $this->images->image($assetId);

            if (null !== $image) {
                return $image;
            }
        }

        return null;
    }
}
