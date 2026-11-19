<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\Excerpt;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function mb_strlen;
use function str_repeat;

/**
 * @internal
 */
#[CoversClass(Excerpt::class)]
#[Group('unit')]
final class ExcerptTest extends TestCase
{
    /**
     * @return array<string, array{string, int, string}>
     */
    public static function shortenedTexts(): array
    {
        return [
            'short text untouched'              => ['A church, now a home.', 155, 'A church, now a home.'],
            'tags stripped and space collapsed' => [
                "<p>A church,\n\n  <em>now</em> a home.</p>",
                155,
                'A church, now a home.',
            ],
            'entities decoded'                  => ['Fish &amp; chips', 155, 'Fish & chips'],
            'cut at the last whole word'        => ['The quick brown fox jumps', 15, 'The quick…'],
            'dangling punctuation dropped'      => ['Apples, pears, plums and more', 15, 'Apples, pears…'],
            'dangling dash dropped'             => ['Home – a church in the hills', 8, 'Home…'],
            'one long word cut mid-word'        => ['Supercalifragilistic', 10, 'Supercali…'],
            'early space ignored'               => ['A supercalifragilistic word', 12, 'A supercali…'],
            'no limit returns the plain text'   => ['<b>Bold</b> text', 0, 'Bold text'],
            'multibyte letters kept whole'      => ['Café crème brûlée à la maison', 12, 'Café crème…'],
        ];
    }

    #[Test]
    public function neverExceedsTheLimit(): void
    {
        static::assertLessThanOrEqual(155, mb_strlen(Excerpt::of(str_repeat('word ', times: 100), limit: 155)));
    }

    #[Test]
    #[DataProvider('shortenedTexts')]
    public function shortensTextToTheLimit(string $text, int $limit, string $expected): void
    {
        static::assertSame($expected, Excerpt::of($text, $limit));
    }
}
