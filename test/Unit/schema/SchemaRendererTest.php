<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\schema;

use JsonException;
use parallelogram\seo\schema\SchemaRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function json_decode;
use function str_contains;
use function substr;

use const INF;
use const JSON_THROW_ON_ERROR;

/**
 * @internal
 */
#[CoversClass(SchemaRenderer::class)]
#[Group('unit')]
final class SchemaRendererTest extends TestCase
{
    /**
     * @throws JsonException
     */
    #[Test]
    public function keepsValuesFromClosingTheScript(): void
    {
        $name = "</script><b>Tom & Jerry's\u{2028}";
        $html = SchemaRenderer::render([['@type' => 'Thing', 'name' => $name]]);
        $json = substr($html, offset: 35, length: -10);

        static::assertSame(
            [
                false,
                false,
                false,
                false,
                ['@context' => 'https://schema.org', '@graph' => [['@type' => 'Thing', 'name' => $name]]],
            ],
            [
                str_contains($json, '<'),
                str_contains($json, '>'),
                str_contains($json, '&'),
                str_contains($json, "\u{2028}"),
                json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR),
            ],
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function refusesValuesJsonCannotHold(): void
    {
        $this->expectException(JsonException::class);

        SchemaRenderer::render([['@type' => 'Thing', 'value' => INF]]);
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function rendersNothingForAnEmptyGraph(): void
    {
        static::assertSame('', SchemaRenderer::render([]));
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function writesUrlsAndUnicodeAsTheyAre(): void
    {
        static::assertStringContainsString(
            '"url":"https://example.test/建筑"',
            SchemaRenderer::render([['@type' => 'Thing', 'url' => 'https://example.test/建筑']]),
        );
    }
}
