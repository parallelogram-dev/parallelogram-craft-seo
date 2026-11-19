<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\Step;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Step::class)]
#[Group('unit')]
final class StepTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function provideNonSteps(): array
    {
        return [
            'empty'         => [''],
            'bad index'     => ['gallery[x]'],
            'leading digit' => ['1title'],
            'trailing dot'  => ['section.'],
            'open bracket'  => ['gallery['],
        ];
    }

    /**
     * @return array<string, array{string, string, int, bool}>
     */
    public static function provideSteps(): array
    {
        return [
            'handle'        => ['seoTitle', 'seoTitle', 0, false],
            'indexed'       => ['gallery[2]', 'gallery', 2, true],
            'index of zero' => ['gallery[0]', 'gallery', 0, true],
            'dotted path'   => ['section.name', 'section.name', 0, false],
        ];
    }

    #[Test]
    #[DataProvider('provideNonSteps')]
    public function rejectsTextThatIsNotAStep(string $text): void
    {
        static::assertNull(Step::parse($text));
    }

    #[Test]
    #[DataProvider('provideSteps')]
    public function splitsAStepIntoHandleAndIndex(string $text, string $handle, int $index, bool $indexed): void
    {
        static::assertEquals(new Step($handle, $index, $indexed), Step::parse($text));
    }
}
