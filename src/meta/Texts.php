<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Titles and descriptions an editor typed over the fallbacks, for search
 * results and, separately, for sharing.
 *
 * @api
 */
final readonly class Texts
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $ogTitle = null,
        public ?string $ogDescription = null,
    ) {}
}
