<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use Override;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\SiteValuesRepositoryInterface;

/**
 * Site values kept in memory.
 *
 * @internal
 */
final class InMemorySiteValues implements SiteValuesRepositoryInterface
{
    /**
     * @param array<int, SiteValues> $values
     */
    public function __construct(
        private array $values = [],
    ) {}

    #[Override]
    public function forSite(int $siteId): SiteValues
    {
        return $this->values[$siteId] ?? new SiteValues();
    }

    #[Override]
    public function save(int $siteId, SiteValues $values): void
    {
        $this->values[$siteId] = $values;
    }
}
