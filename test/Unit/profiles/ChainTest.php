<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\Chain;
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
#[CoversClass(Chain::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class ChainTest extends TestCase
{
    /**
     * @return array<string, array{mixed, list<string>}>
     */
    public static function provideChains(): array
    {
        return [
            'arrows'                => ['seoTitle → title', ['seoTitle', 'title']],
            'ascii arrows'          => ['hero -> gallery[0] -> default', ['hero', 'gallery[0]', 'default']],
            'commas'                => ['summary, default', ['summary', 'default']],
            'list'                  => [[' seoTitle ', 'title', '', 4], ['seoTitle', 'title']],
            'blank string'          => ['  ', []],
            'neither list nor text' => [12, []],
        ];
    }

    #[Test]
    public function printsWithArrows(): void
    {
        static::assertSame('hero → default', (new Chain(['hero', 'default']))->toString());
    }

    /**
     * @param list<string> $steps
     */
    #[Test]
    #[DataProvider('provideChains')]
    public function readsStepsFromConfigOrAForm(mixed $value, array $steps): void
    {
        static::assertSame($steps, Chain::from($value)->steps);
    }

    #[Test]
    public function saysWhetherItHasSteps(): void
    {
        static::assertSame([true, false], [(new Chain([]))->isEmpty(), (new Chain(['title']))->isEmpty()]);
    }
}
