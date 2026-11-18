<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\Alternate;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaRenderer;
use parallelogram\seo\meta\OpenGraph;
use parallelogram\seo\meta\Share;
use parallelogram\seo\meta\SocialImage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function str_contains;

/**
 * @internal
 */
#[CoversClass(MetaRenderer::class)]
#[UsesClass(Alternate::class)]
#[UsesClass(Links::class)]
#[UsesClass(Meta::class)]
#[UsesClass(OpenGraph::class)]
#[UsesClass(Share::class)]
#[UsesClass(SocialImage::class)]
#[Group('unit')]
final class MetaRendererTest extends TestCase
{
    #[Test]
    public function escapesEveryValue(): void
    {
        $html = MetaRenderer::render(new Meta(
            '<script>"Fish" & chips</script>',
            'It\'s "quoted"',
            'index, follow',
            new Links('https://example.test/?a=1&b=2', [new Alternate('en"au', 'https://example.test/<x>')]),
            new OpenGraph('website', 'Tom & Jerry', 'en', new Share('<b>Shared</b>')),
        ));

        static::assertSame(
            [false, false, true, true, true, true],
            [
                str_contains($html, '<script>'),
                str_contains($html, '"Fish"'),
                str_contains($html, '<title>&lt;script&gt;&quot;Fish&quot; &amp; chips&lt;/script&gt;</title>'),
                str_contains($html, 'content="It&apos;s &quot;quoted&quot;"'),
                str_contains($html, 'href="https://example.test/?a=1&amp;b=2"'),
                str_contains($html, 'hreflang="en&quot;au" href="https://example.test/&lt;x&gt;"'),
            ],
        );
    }

    #[Test]
    public function leavesOutAMissingCanonicalUrl(): void
    {
        $html = MetaRenderer::render(
            new Meta(
                'Home',
                null,
                'index, follow',
                new Links(null),
                new OpenGraph('website', 'IF', 'en', new Share('Home')),
            ),
        );

        static::assertStringNotContainsString('canonical', $html);
    }

    #[Test]
    public function leavesOutEmptyValuesAndUsesASmallCardWithoutAnImage(): void
    {
        $html = MetaRenderer::render(new Meta(
            'Home',
            '',
            'noindex, nofollow',
            new Links(''),
            new OpenGraph('website', '', 'en', new Share('Home')),
        ));

        static::assertSame(
            '<title>Home</title>'
                . "\n"
                . '<meta name="robots" content="noindex, nofollow">'
                . "\n"
                . '<meta property="og:type" content="website">'
                . "\n"
                . '<meta property="og:title" content="Home">'
                . "\n"
                . '<meta property="og:locale" content="en">'
                . "\n"
                . '<meta name="twitter:card" content="summary">'
                . "\n"
                . '<meta name="twitter:title" content="Home">'
                . "\n",
            $html,
        );
    }

    #[Test]
    public function rendersEveryTagForAFullPage(): void
    {
        $html = MetaRenderer::render(new Meta(
            'Church House | IF',
            'A church, now a home.',
            'index, follow',
            new Links('https://example.test/church-house', [
                new Alternate('en-au', 'https://example.test/church-house'),
                new Alternate('x-default', 'https://example.test/church-house'),
            ]),
            new OpenGraph('article', 'IF Architecture', 'en_AU', new Share(
                'Church House',
                'Shared description',
                new SocialImage('https://example.test/hero.jpg', 1200, 630, 'The nave'),
            )),
        ));

        static::assertSame(
            <<<'HTML'
                <title>Church House | IF</title>
                <meta name="description" content="A church, now a home.">
                <meta name="robots" content="index, follow">
                <link rel="canonical" href="https://example.test/church-house">
                <link rel="alternate" hreflang="en-au" href="https://example.test/church-house">
                <link rel="alternate" hreflang="x-default" href="https://example.test/church-house">
                <meta property="og:type" content="article">
                <meta property="og:site_name" content="IF Architecture">
                <meta property="og:title" content="Church House">
                <meta property="og:description" content="Shared description">
                <meta property="og:url" content="https://example.test/church-house">
                <meta property="og:locale" content="en_AU">
                <meta property="og:image" content="https://example.test/hero.jpg">
                <meta property="og:image:width" content="1200">
                <meta property="og:image:height" content="630">
                <meta property="og:image:alt" content="The nave">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="Church House">
                <meta name="twitter:description" content="Shared description">
                <meta name="twitter:image" content="https://example.test/hero.jpg">
                <meta name="twitter:image:alt" content="The nave">

                HTML,
            $html,
        );
    }
}
