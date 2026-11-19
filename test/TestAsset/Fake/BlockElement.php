<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use craft\base\Element;
use Override;

/**
 * An element without a title whose field values a test supplies, standing in
 * for a Matrix block.
 *
 * @internal
 */
final class BlockElement extends Element
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        private readonly array $values = [],
        ?string $title = null,
    ) {
        parent::__construct();
        $this->title = $title;
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function getSerializedFieldValues(?array $fieldHandles = null): array
    {
        return $this->values;
    }
}
