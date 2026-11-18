<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Reads one step of a fallback chain from an element: a field or attribute
 * handle, optionally with an index for relation fields (`gallery[1]`).
 *
 * @api
 */
interface FieldReaderInterface
{
    /**
     * The related or chosen asset's ID, or null when the step gives none.
     */
    public function assetId(string $step): ?int;

    /**
     * Plain text, without markup, or null when the step gives none.
     */
    public function text(string $step): ?string;
}
