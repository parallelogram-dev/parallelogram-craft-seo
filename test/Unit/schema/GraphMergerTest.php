<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\schema;

use parallelogram\seo\schema\GraphMerger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(GraphMerger::class)]
#[Group('unit')]
final class GraphMergerTest extends TestCase
{
    private const array PRIMARY = ['@type' => 'Product', '@id' => 'https://example.test/a#primary', 'sku' => 'A1'];

    private const array WEBSITE = ['@type' => 'WebSite', '@id' => 'https://example.test/#website'];

    #[Test]
    public function addsNodesWithoutAMatchingIdToTheEnd(): void
    {
        $event = ['@type' => 'Event', 'name' => 'Open house'];
        $other = ['@type' => 'Thing', '@id' => 'https://example.test/#other'];
        $blank = ['@type' => 'Thing', '@id' => ''];

        static::assertSame(
            [self::WEBSITE, $event, $other, $blank],
            GraphMerger::merge([self::WEBSITE], [$event, $other, $blank]),
        );
    }

    #[Test]
    public function mergesANodeIntoTheOneWithItsId(): void
    {
        $merged = GraphMerger::merge([self::WEBSITE, self::PRIMARY], [[
            '@id'   => 'https://example.test/a#primary',
            '@type' => 'Place',
            'sku'   => null,
            'name'  => 'Church House',
        ]]);

        static::assertSame(
            [self::WEBSITE, ['@type' => 'Place', '@id' => 'https://example.test/a#primary', 'name' => 'Church House']],
            $merged,
        );
    }
}
