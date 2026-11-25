<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\ChainResolver;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\test\TestAsset\Fake\ArrayFields;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ChainResolver::class)]
#[UsesClass(Chain::class)]
#[Group('unit')]
final class ChainResolverTest extends TestCase
{
    #[Test]
    public function collapsesWhitespaceInText(): void
    {
        $fields = new ArrayFields(['summary' => "  Two\n   lines  "]);

        static::assertSame('Two lines', ChainResolver::text(new Chain(['summary']), $fields, default: null));
    }

    #[Test]
    public function givesNothingWhenNoStepHasAValue(): void
    {
        static::assertSame(
            [null, null],
            [
                ChainResolver::text(new Chain(['seoTitle', 'default']), new ArrayFields(), default: null),
                ChainResolver::assetId(new Chain(['hero', 'default']), new ArrayFields(), default: null),
            ],
        );
    }

    #[Test]
    public function listsEveryAssetFoundInChainOrderOnce(): void
    {
        $fields = new ArrayFields(assets: ['hero' => 3, 'gallery[0]' => 9, 'logo' => 4]);

        static::assertSame([3, 9, 4], ChainResolver::assetIds(
            new Chain(['missing', 'hero', 'default', 'gallery[0]', 'logo']),
            $fields,
            default: 9,
        ));
    }

    #[Test]
    public function skipsBlankTextToTheNextStep(): void
    {
        $fields = new ArrayFields(['seoTitle' => '   ', 'title' => 'Church House']);

        static::assertSame('Church House', ChainResolver::text(
            new Chain(['seoTitle', 'title']),
            $fields,
            default: 'Site',
        ));
    }

    #[Test]
    public function usesTheDefaultAtTheDefaultStep(): void
    {
        static::assertSame(
            ['Site description', 9],
            [
                ChainResolver::text(
                    new Chain(['summary', 'default', 'title']),
                    new ArrayFields(['title' => 'x']),
                    default: 'Site description',
                ),
                ChainResolver::assetId(new Chain(['hero', 'default']), new ArrayFields(), default: 9),
            ],
        );
    }

    #[Test]
    public function usesTheFirstAssetFound(): void
    {
        $fields = new ArrayFields(assets: ['gallery[0]' => 4, 'hero' => 3]);

        static::assertSame(3, ChainResolver::assetId(
            new Chain(['missing', 'hero', 'gallery[0]']),
            $fields,
            default: 9,
        ));
    }
}
