<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * The element a page shows (if any), how to read its fields, and its links.
 *
 * @api
 */
final readonly class ElementSource
{
    public function __construct(
        public ?object $element = null,
        public FieldReaderInterface $fields = new NoFields(),
        public Links $links = new Links(),
    ) {}
}
