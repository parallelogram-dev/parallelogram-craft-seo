<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

/**
 * What a page is about, as its profile describes it: a schema.org type, the
 * thing's own name and description (without the site's patterns), and the
 * properties its profile maps, nested by property path.
 *
 * @api
 */
final readonly class Entity
{
    /**
     * @param array<array-key, mixed> $properties
     */
    public function __construct(
        public string $type,
        public string $name,
        public ?string $description = null,
        public array $properties = [],
    ) {}
}
