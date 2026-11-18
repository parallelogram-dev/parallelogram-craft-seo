<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\OverrideData;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\Texts;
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
#[CoversClass(OverrideData::class)]
#[CoversClass(OverrideValues::class)]
#[CoversClass(Texts::class)]
#[CoversClass(Indexing::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class OverrideDataTest extends TestCase
{
    /**
     * @return array<string, array{string|null, bool}>
     */
    public static function canonicalProvider(): array
    {
        return [
            'empty'               => [null, true],
            'https'               => ['https://example.com/page', true],
            'http'                => ['http://example.com/', true],
            'upper-case scheme'   => ['HTTPS://example.com/', true],
            'relative path'       => ['/page', false],
            'no scheme'           => ['example.com/page', false],
            'another scheme'      => ['ftp://example.com/page', false],
            'javascript'          => ['javascript:alert(1)', false],
            'scheme without host' => ['https://', false],
        ];
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function flagProvider(): array
    {
        return [
            'lightswitch on'  => ['1', true],
            'lightswitch off' => ['', false],
            'stored true'     => [true, true],
            'stored false'    => [false, false],
            'missing'         => [null, false],
        ];
    }

    #[Test]
    #[DataProvider('canonicalProvider')]
    public function acceptsOnlyAbsoluteHttpCanonicalUrls(?string $url, bool $valid): void
    {
        static::assertSame($valid, OverrideData::canonicalIsValid($url));
    }

    #[Test]
    public function keepsEveryValueThroughAStoreAndReload(): void
    {
        $values = new OverrideValues(
            new Texts('Church House', 'A church made a home.', 'Share title', 'Share description'),
            12,
            new Indexing(
                noindex: true,
                nofollow: true,
                excludeFromSitemap: true,
            ),
            'https://example.com/original',
        );

        static::assertEquals($values, OverrideData::fromArray(OverrideData::toArray($values)));
    }

    #[Test]
    public function readsAPostedForm(): void
    {
        $values = OverrideData::fromArray([
            'title'              => '  Church House  ',
            'description'        => '',
            'ogTitle'            => ' ',
            'image'              => ['34'],
            'noindex'            => '1',
            'nofollow'           => '',
            'excludeFromSitemap' => '1',
            'canonical'          => '',
        ]);

        static::assertEquals(
            new OverrideValues(new Texts('Church House'), 34, new Indexing(
                noindex: true,
                excludeFromSitemap: true,
            )),
            $values,
        );
    }

    #[Test]
    #[DataProvider('flagProvider')]
    public function readsFlagsFromFormsAndStoredData(mixed $value, bool $on): void
    {
        static::assertSame($on, OverrideData::fromArray(['noindex' => $value])->indexing->noindex);
    }

    #[Test]
    public function readsNothingFromAnEmptyOrUnreadableArray(): void
    {
        static::assertEquals(
            [new OverrideValues(), new OverrideValues()],
            [OverrideData::fromArray([]), OverrideData::fromArray(['image' => 'none', 'title' => ['nested']])],
        );
    }

    #[Test]
    public function treatsValuesWithNothingOverriddenAsEmpty(): void
    {
        static::assertSame(
            [true, false, false],
            [
                OverrideData::isEmpty(new OverrideValues()),
                OverrideData::isEmpty(new OverrideValues(new Texts('Title'))),
                OverrideData::isEmpty(new OverrideValues(indexing: new Indexing(nofollow: true))),
            ],
        );
    }
}
