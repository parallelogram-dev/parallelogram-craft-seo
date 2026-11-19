<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\schema\Entity;

/**
 * What a resolved element carries besides its texts and image: its links,
 * its main schema.org entity when its profile names a schema type, and its
 * title before the site's pattern, which sharing uses.
 *
 * @api
 */
final readonly class ElementFacts
{
    public function __construct(
        public Links $links = new Links(),
        public ?Entity $entity = null,
        public ?string $plainTitle = null,
    ) {}
}
