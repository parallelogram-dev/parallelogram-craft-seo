<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * A page's own URL and its other language versions.
 *
 * @api
 */
final readonly class Links
{
    /**
     * @param list<Alternate> $alternates
     */
    public function __construct(
        public ?string $url = null,
        public array $alternates = [],
    ) {}
}
