<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use function preg_replace;
use function strtolower;
use function ucfirst;

/**
 * What a profile applies to.
 *
 * @api
 */
enum ProfileTarget: string
{
    case CategoryGroup = 'categoryGroup';
    case EntryType     = 'entryType';
    case ProductType   = 'productType';
    case Section       = 'section';

    /**
     * The case name as words, e.g. "Category group".
     */
    public function label(): string
    {
        return ucfirst(strtolower((string) preg_replace('/(?<!^)([A-Z])/', replacement: ' $1', subject: $this->name)));
    }
}
