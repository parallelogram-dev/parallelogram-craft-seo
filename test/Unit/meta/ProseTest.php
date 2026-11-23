<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\Prose;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Prose::class)]
#[Group('unit')]
final class ProseTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideMarkup(): array
    {
        $paragraph = 'Beginning in the early 1980s, Williams documented the streets.';

        return [
            'a heading before a paragraph' => ["<h1>Biography</h1><p>{$paragraph}</p>", $paragraph],
            'short pieces kept alone'      => ['<h2>Terms</h2><p>Read these.</p>', 'Terms Read these.'],
            'paragraphs joined' => ["<p>{$paragraph}</p><br><p>{$paragraph}</p>", "{$paragraph} {$paragraph}"],
            'a line break within a paragraph' => [
                '<p>Mary Digiglio recognised in Doyles Guide as a Recommended:<br>Property Lawyer, 2022</p>',
                'Mary Digiglio recognised in Doyles Guide as a Recommended: Property Lawyer, 2022',
            ],
            'list items as pieces'            => ["<ul><li>One</li><li>{$paragraph}</li></ul>", $paragraph],
            'short pieces after a paragraph'  => [
                "<h2>Awards</h2><p>{$paragraph}</p><ul><li>NSW, 2022</li></ul>",
                "{$paragraph} NSW, 2022",
            ],
            'inline markup kept together'     => ['<p>Fish &amp; <b>chips</b></p>', 'Fish & chips'],
            'plain text'                      => ['Just words', 'Just words'],
            'nothing'                         => ['<p> </p>', ''],
        ];
    }

    #[Test]
    public function hasNoPassageWithoutPieces(): void
    {
        static::assertNull(Prose::passage([]));
    }

    #[DataProvider('provideMarkup')]
    #[Test]
    public function readsTheProseOfMarkup(string $html, string $prose): void
    {
        static::assertSame($prose, Prose::of($html));
    }
}
