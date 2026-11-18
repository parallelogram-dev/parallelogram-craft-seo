<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use craft\base\Element;
use Override;

/**
 * Stands in for a Commerce product: its reference handle is `product` and it
 * has a product type.
 *
 * @internal
 */
final class ProductElement extends Element
{
    public ?object $type = null;

    #[Override]
    public static function refHandle(): ?string
    {
        return 'product';
    }
}
