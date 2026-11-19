<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use ArrayObject;
use parallelogram\seo\rootfiles\DefaultBodies;
use parallelogram\seo\rootfiles\RootFileSandbox;
use parallelogram\seo\test\TestAsset\Fake\StaticEntryList;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Twig\Error\Error;
use Twig\Error\SyntaxError;
use Twig\Sandbox\SecurityError;

/**
 * Bodies are written by editors, so anything outside the allowlist must
 * fail to render rather than reach PHP, Craft or the file system.
 *
 * @internal
 */
#[CoversClass(RootFileSandbox::class)]
#[Group('unit')]
final class RootFileSandboxTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function provideEscapes(): array
    {
        return [
            'include a template'            => ['{% include "secrets" %}'],
            'extend a template'             => ['{% extends "layout" %}'],
            'import macros'                 => ['{% import "macros" as m %}'],
            'define a macro'                => ['{% macro m() %}{% endmacro %}'],
            'embed a template'              => ['{% embed "x" %}{% endembed %}'],
            'use blocks'                    => ['{% use "blocks" %}'],
            'apply a filter to a block'     => ['{% apply upper %}x{% endapply %}'],
            'run a callable through map'    => ['{{ ["id"]|map("system")|join }}'],
            'run a callable through filter' => ['{{ ["id"]|filter("system")|join }}'],
            'sort with a callable'          => ['{{ [2, 1]|sort("system")|join }}'],
            'read a constant'               => ['{{ constant("PHP_VERSION") }}'],
            'read a template source'        => ['{{ source("x") }}'],
            'call attribute'                => ['{{ attribute(object, "count") }}'],
            'call block'                    => ['{{ block("x") }}'],
            'call an object method'         => ['{{ object.count() }}'],
            'read an object property'       => ['{{ object.flags }}'],
            'print raw'                     => ['{{ "<b>"|raw }}'],
            'call an unlisted function'     => ['{{ cycle(["a"], 0) }}'],
            'use an unlisted test'          => ['{{ 1 is constant("PHP_INT_MAX") ? 1 }}'],
        ];
    }

    /**
     * @throws Error
     */
    #[Test]
    public function letsBodiesListEntries(): void
    {
        $body = '{% for entry in craft.entries("projects", 1) %}- [{{ entry.title|upper }}]({{ entry.url }}){% endfor %}';

        static::assertSame('- [NAVE](https://example.test/nave)', (new RootFileSandbox())->render($body, [
            'craft' => new StaticEntryList([
                ['title' => 'Nave', 'url' => 'https://example.test/nave', 'description' => '', 'updated' => ''],
                ['title' => 'Apse', 'url' => 'https://example.test/apse', 'description' => '', 'updated' => ''],
            ]),
        ]));
    }

    /**
     * @throws Error
     */
    #[Test]
    public function letsBodiesUseTheListedFiltersFunctionsAndTests(): void
    {
        static::assertSame(
            'A,B|2|x|3|y',
            (new RootFileSandbox())->render(
                '{% set items = ["a", "b"] %}{{ items|join(",")|upper }}|{{ items|length }}|{{ missing|default("x") }}'
                    . '|{{ max(range(1, 3)) }}|{{ missing is defined ? "n" : "y" }}',
                [],
            ),
        );
    }

    /**
     * @throws Error
     */
    #[Test]
    #[DataProvider('provideEscapes')]
    public function refusesAnythingOutsideTheAllowlist(string $body): void
    {
        $this->expectException(SecurityError::class);

        (new RootFileSandbox())->render($body, ['object' => new ArrayObject([1])]);
    }

    /**
     * @throws Error
     */
    #[Test]
    public function rendersTheDefaultBodiesAsPlainText(): void
    {
        $variables = [
            'siteName'    => 'IF & Co',
            'description' => 'Architecture <and> interiors.',
            'sitemapUrl'  => 'https://example.test/sitemap.xml',
            'site'        => ['url' => 'https://example.test/', 'language' => 'en-AU'],
        ];
        $sandbox = new RootFileSandbox();

        static::assertSame(
            [
                "User-agent: *\nDisallow: /cpresources/\nDisallow: /vendor/\nDisallow: /.env\nDisallow: /cache/\n\nSitemap: https://example.test/sitemap.xml\n",
                "/* SITE */\nName: IF & Co\nURL: https://example.test/\nLanguage: en-AU\n",
                "# IF & Co\n\n> Architecture <and> interiors.\n",
            ],
            [
                $sandbox->render(DefaultBodies::ROBOTS, $variables),
                $sandbox->render(DefaultBodies::HUMANS, $variables),
                $sandbox->render(DefaultBodies::LLMS, $variables),
            ],
        );
    }

    /**
     * @throws Error
     */
    #[Test]
    public function reportsSyntaxErrors(): void
    {
        $this->expectException(SyntaxError::class);

        (new RootFileSandbox())->render('{% if %}', []);
    }

    #[Test]
    public function usesAStrictPolicy(): void
    {
        static::assertTrue(RootFileSandbox::policy()->isStrict());
    }
}
