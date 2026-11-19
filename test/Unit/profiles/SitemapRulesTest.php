<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\ChangeFrequency;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\SitemapRules;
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
#[CoversClass(SitemapRules::class)]
#[CoversClass(Listing::class)]
#[CoversClass(ChangeFrequency::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class SitemapRulesTest extends TestCase
{
    /**
     * @return array<string, array{mixed, bool|null}>
     */
    public static function provideInclusion(): array
    {
        return [
            'true'          => [true, true],
            'false'         => [false, false],
            'form yes'      => ['1', true],
            'form no'       => ['0', false],
            'number yes'    => [1, true],
            'number no'     => [0, false],
            'form inherit'  => ['', null],
            'missing'       => [null, null],
            'anything else' => ['maybe', null],
        ];
    }

    /**
     * @return array<string, array{mixed, float|null}>
     */
    public static function providePriorities(): array
    {
        return [
            'a float'      => [0.75, 0.8],
            'a form value' => ['0.4', 0.4],
            'an integer'   => [1, 1.0],
            'too high'     => [3, 1.0],
            'too low'      => ['-1', 0.0],
            'blank'        => ['', null],
            'not a number' => ['high', null],
            'missing'      => [null, null],
        ];
    }

    #[Test]
    public function fillsUnsetRulesFromAFallback(): void
    {
        static::assertEquals(
            new SitemapRules(false, 0.5, ChangeFrequency::Monthly),
            (new SitemapRules(priority: 0.5))->or(new SitemapRules(false, 0.1, ChangeFrequency::Monthly)),
        );
    }

    #[Test]
    #[DataProvider('providePriorities')]
    public function keepsPrioritiesBetweenZeroAndOne(mixed $priority, ?float $expected): void
    {
        static::assertSame($expected, SitemapRules::fromConfig(['priority' => $priority])->priority);
    }

    #[Test]
    public function listsPagesUnlessLeftOut(): void
    {
        static::assertSame(
            [true, true, false],
            [(new SitemapRules())->listed(), (new SitemapRules(true))->listed(), (new SitemapRules(false))->listed()],
        );
    }

    #[Test]
    public function readsTheIndexPageWithoutSurroundingSlashes(): void
    {
        $listing = Listing::fromConfig(['indexPage' => ' /projects/ ', 'sitemap' => ['changefreq' => 'never']]);

        static::assertEquals(
            ['projects', ChangeFrequency::Never, ''],
            [$listing->indexPage, $listing->sitemap->changeFrequency, Listing::fromConfig([])->indexPage],
        );
    }

    #[Test]
    #[DataProvider('provideInclusion')]
    public function readsWhetherPagesAreListed(mixed $include, ?bool $expected): void
    {
        static::assertSame($expected, SitemapRules::fromConfig(['include' => $include])->include);
    }

    #[Test]
    public function roundTripsThroughProjectConfig(): void
    {
        $config = ['include' => false, 'priority' => 0.6, 'changefreq' => 'yearly'];

        static::assertSame(
            [$config, ['include' => null, 'priority' => null, 'changefreq' => null]],
            [SitemapRules::fromConfig($config)->toConfig(), SitemapRules::fromConfig('not config')->toConfig()],
        );
    }
}
