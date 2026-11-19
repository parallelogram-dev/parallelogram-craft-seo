<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use Override;
use parallelogram\seo\rootfiles\RootFileBodiesInterface;

/**
 * Root-file bodies kept in memory.
 *
 * @internal
 */
final class InMemoryRootFileBodies implements RootFileBodiesInterface
{
    /**
     * @param array<int, array<string, string>> $bodies Bodies by site ID, then file handle.
     */
    public function __construct(
        private array $bodies = [],
    ) {}

    #[Override]
    public function find(int $siteId, string $handle): ?string
    {
        return $this->bodies[$siteId][$handle] ?? null;
    }

    #[Override]
    public function forSite(int $siteId): array
    {
        return $this->bodies[$siteId] ?? [];
    }

    #[Override]
    public function reset(int $siteId, string $handle): void
    {
        unset($this->bodies[$siteId][$handle]);
    }

    #[Override]
    public function save(int $siteId, string $handle, string $body): void
    {
        $this->bodies[$siteId][$handle] = $body;
    }
}
