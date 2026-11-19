<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\schema\Entity;

/**
 * What a resolved element carries besides its texts and image: its links
 * and, when its profile names a schema type, its main schema.org entity.
 *
 * @api
 */
final readonly class ElementFacts
{
    public function __construct(
        public Links $links = new Links(),
        public ?Entity $entity = null,
    ) {}
}
