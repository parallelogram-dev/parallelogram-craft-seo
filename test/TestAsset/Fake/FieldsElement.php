<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use craft\base\Element;
use Override;

/**
 * An element whose `value` attribute holds whatever a test puts there, for
 * reading fallback-chain steps. It has a route, like a page would.
 *
 * @internal
 */
final class FieldsElement extends Element
{
    public mixed $value = null;

    /**
     * A route, so a URL manager accepts the element as the matched one.
     */
    #[Override]
    protected function route(): string
    {
        return 'templates/render';
    }
}
