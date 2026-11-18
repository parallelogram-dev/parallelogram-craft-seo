<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * What an editor has overridden for one element in the SEO field. Empty
 * values mean "use the fallbacks".
 *
 * @api
 */
final readonly class OverrideValues
{
    public function __construct(
        public Texts $texts = new Texts(),
        public ?int $imageId = null,
        public Indexing $indexing = new Indexing(),
        public ?string $canonical = null,
    ) {}
}
