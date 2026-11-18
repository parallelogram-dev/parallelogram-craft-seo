<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use Override;

/**
 * The fields of a page that isn't an element: every step gives nothing, so
 * only `default` steps find a value.
 *
 * @api
 */
final readonly class NoFields implements FieldReaderInterface
{
    #[Override]
    public function assetId(string $step): ?int
    {
        return null;
    }

    #[Override]
    public function text(string $step): ?string
    {
        return null;
    }
}
