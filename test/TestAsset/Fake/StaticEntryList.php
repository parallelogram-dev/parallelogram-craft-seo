<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use Override;
use parallelogram\seo\rootfiles\EntryListInterface;

use function array_slice;

/**
 * Lists the same pages for any section, as many as asked for.
 *
 * @internal
 */
final readonly class StaticEntryList implements EntryListInterface
{
    /**
     * @param list<array{title: string, url: string, description: string, updated: string}> $entries
     */
    public function __construct(
        private array $entries,
    ) {}

    #[Override]
    public function entries(string $section, int $limit = 100): array
    {
        return array_slice($this->entries, offset: 0, length: $limit);
    }
}
