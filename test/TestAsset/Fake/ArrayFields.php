<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use Override;
use parallelogram\seo\meta\FieldReaderInterface;

/**
 * Field values by step, for resolver tests.
 *
 * @internal
 */
final readonly class ArrayFields implements FieldReaderInterface
{
    /**
     * @param array<string, string> $text
     * @param array<string, int> $assets
     */
    public function __construct(
        private array $text = [],
        private array $assets = [],
    ) {}

    #[Override]
    public function assetId(string $step): ?int
    {
        return $this->assets[$step] ?? null;
    }

    #[Override]
    public function text(string $step): ?string
    {
        return $this->text[$step] ?? null;
    }
}
