<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\Alternate;
use parallelogram\seo\meta\Alternates;
use parallelogram\seo\meta\CanonicalUrl;
use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\Robots;
use parallelogram\seo\meta\SiteVersion;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Alternate::class)]
#[CoversClass(Alternates::class)]
#[CoversClass(SiteVersion::class)]
#[CoversClass(CanonicalUrl::class)]
#[CoversClass(Robots::class)]
#[UsesClass(Indexing::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class LinksAndRobotsTest extends TestCase
{
    /**
     * @return array<string, array{string, array<string, mixed>, list<string>, string}>
     */
    public static function provideCanonicals(): array
    {
        return [
            'strips everything' => ['https://example.test/a?x=1#top', ['x' => '1'], ['page'], 'https://example.test/a'],
            'keeps allowed'     => [
                'https://example.test/a',
                ['page' => '3', 'sort' => 'new', 'q' => 'x'],
                ['sort', 'page'],
                'https://example.test/a?sort=new&page=3',
            ],
            'skips empty'       => ['https://example.test/a', ['page' => ''], ['page'], 'https://example.test/a'],
            'skips arrays'      => ['https://example.test/a', ['page' => ['1']], ['page'], 'https://example.test/a'],
            'encodes values'    => [
                'https://example.test/a',
                ['tag' => 'a b&c'],
                ['tag'],
                'https://example.test/a?tag=a%20b%26c',
            ],
        ];
    }

    /**
     * @return array<string, array{Indexing, string}>
     */
    public static function provideIndexing(): array
    {
        return [
            'open'     => [new Indexing(), 'index, follow'],
            'noindex'  => [new Indexing(noindex: true), 'noindex, follow'],
            'nofollow' => [new Indexing(nofollow: true), 'index, nofollow'],
            'neither'  => [
                new Indexing(
                    noindex: true,
                    nofollow: true,
                ),
                'noindex, nofollow',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $query
     * @param list<string> $allowed
     */
    #[Test]
    #[DataProvider('provideCanonicals')]
    public function buildsCanonicalUrls(string $base, array $query, array $allowed, string $expected): void
    {
        static::assertSame($expected, CanonicalUrl::build($base, $query, $allowed));
    }

    #[Test]
    #[DataProvider('provideIndexing')]
    public function followsTheEditorsChoiceOnTheLiveSite(Indexing $indexing, string $robots): void
    {
        static::assertSame($robots, Robots::live($indexing));
    }

    #[Test]
    public function givesNoAlternatesForASingleSite(): void
    {
        $versions = [new SiteVersion('en-AU', 'https://example.test/'), new SiteVersion('zh', null, primary: true)];

        static::assertSame([[], []], [Alternates::withDefault($versions), Alternates::withoutDefault($versions)]);
    }

    #[Test]
    public function linksEveryLiveVersion(): void
    {
        $versions = [
            new SiteVersion('en-AU', 'https://example.test/', primary: true),
            new SiteVersion('zh_CN', 'https://example.test/zh/'),
            new SiteVersion('fr', ''),
        ];

        static::assertEquals(
            [new Alternate('en-au', 'https://example.test/'), new Alternate('zh-cn', 'https://example.test/zh/')],
            Alternates::withoutDefault($versions),
        );
    }

    #[Test]
    public function pointsXDefaultAtTheFirstVersionWhenThePrimarySiteHasNone(): void
    {
        $versions = [
            new SiteVersion('zh', 'https://example.test/zh/'),
            new SiteVersion('fr', 'https://example.test/fr/'),
            new SiteVersion('en', null, primary: true),
        ];

        static::assertEquals(
            new Alternate('x-default', 'https://example.test/zh/'),
            Alternates::withDefault($versions)[2] ?? null,
        );
    }

    #[Test]
    public function pointsXDefaultAtThePrimarySite(): void
    {
        $versions = [
            new SiteVersion('zh', 'https://example.test/zh/'),
            new SiteVersion('en', 'https://example.test/', primary: true),
        ];

        static::assertEquals(
            new Alternate('x-default', 'https://example.test/'),
            Alternates::withDefault($versions)[2] ?? null,
        );
    }
}
