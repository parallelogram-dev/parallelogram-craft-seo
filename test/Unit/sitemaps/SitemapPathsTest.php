<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\sitemaps;

use parallelogram\seo\sitemaps\SitemapPaths;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SitemapPaths::class)]
#[Group('unit')]
final class SitemapPathsTest extends TestCase
{
    /**
     * @return array<string, array{int, int}>
     */
    public static function provideTotals(): array
    {
        return [
            'none'         => [0, 0],
            'one page'     => [1, 1],
            'exactly full' => [1000, 1],
            'one over'     => [1001, 2],
            'a negative'   => [-5, 0],
        ];
    }

    #[Test]
    public function namesSitemapsByGroupAndPage(): void
    {
        static::assertSame(
            ['sitemaps/section-news-2.xml', 'sitemaps/<group:[a-z]+(?:-[A-Za-z0-9_]+)?>-<page:\d+>.xml'],
            [SitemapPaths::page('section-news', page: 2), SitemapPaths::rule()],
        );
    }

    #[Test]
    #[DataProvider('provideTotals')]
    public function splitsGroupsIntoSitemapsOfAThousand(int $total, int $sitemaps): void
    {
        static::assertSame($sitemaps, SitemapPaths::count($total));
    }

    #[Test]
    public function startsEachSitemapWhereTheLastEnded(): void
    {
        static::assertSame(
            [0, 0, 1000, 2000],
            [SitemapPaths::offset(0), SitemapPaths::offset(1), SitemapPaths::offset(2), SitemapPaths::offset(3)],
        );
    }
}
