<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * An element's description for its meta tags (through the site's pattern)
 * and for its main schema.org entity (without it). Both null when there's
 * none.
 *
 * @api
 */
final readonly class ResolvedDescription
{
    public function __construct(
        public ?string $text = null,
        public ?string $entity = null,
    ) {}
}
