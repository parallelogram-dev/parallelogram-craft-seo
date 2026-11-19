<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Everything about an element's meta that doesn't depend on the request, so
 * it can be cached with the tags it was resolved under.
 *
 * @api
 */
final readonly class ResolvedElement
{
    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?SocialImage $image = null,
        public OverrideValues $overrides = new OverrideValues(),
        public ElementFacts $facts = new ElementFacts(),
    ) {}
}
