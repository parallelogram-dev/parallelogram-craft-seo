<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\SnippetTemplate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SnippetTemplate::class)]
#[Group('unit')]
final class SnippetTemplateTest extends TestCase
{
    #[Test]
    public function fillsTheIdAndAnEscapedNonce(): void
    {
        static::assertSame(
            ['<script nonce="a&quot;b">x("G-1")</script>', '<script>x("G-1")</script>'],
            [
                SnippetTemplate::fill('<script__NONCE__>x("__ID__")</script>', id: 'G-1', nonce: 'a"b'),
                SnippetTemplate::fill('<script__NONCE__>x("__ID__")</script>', id: 'G-1', nonce: ''),
            ],
        );
    }
}
