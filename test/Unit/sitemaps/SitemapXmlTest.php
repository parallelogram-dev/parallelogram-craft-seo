<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\sitemaps;

use DateTimeImmutable;
use DOMDocument;
use DOMXPath;
use parallelogram\seo\meta\Alternate;
use parallelogram\seo\profiles\ChangeFrequency;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\sitemaps\SitemapLink;
use parallelogram\seo\sitemaps\SitemapUrl;
use parallelogram\seo\sitemaps\SitemapXml;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Sitemaps and indexes as the sitemap protocol (with Google's image and
 * hreflang extensions) expects them, read back with XPath.
 *
 * @internal
 */
#[CoversClass(SitemapXml::class)]
#[CoversClass(SitemapUrl::class)]
#[CoversClass(SitemapLink::class)]
#[UsesClass(SitemapRules::class)]
#[UsesClass(Alternate::class)]
#[Group('unit')]
final class SitemapXmlTest extends TestCase
{
    /**
     * The local names of the matching elements.
     *
     * @return list<string>
     */
    private static function names(DOMXPath $xpath, string $query): array
    {
        $nodes = $xpath->query($query);
        $names = [];

        foreach (false === $nodes ? [] : $nodes as $node) {
            $names[] = (string) $node->localName;
        }

        return $names;
    }

    /**
     * @return list<string>
     *
     * @throws Throwable
     */
    private static function values(DOMXPath $xpath, string $query): array
    {
        $nodes = $xpath->query($query);

        if (false === $nodes) {
            return [];
        }

        $values = [];

        foreach ($nodes as $node) {
            $values[] = $node->textContent;
        }

        return $values;
    }

    /**
     * @throws Throwable
     */
    private static function xpath(string $xml): DOMXPath
    {
        $document = new DOMDocument();
        static::assertNotFalse($document->loadXML($xml));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('s', SitemapXml::SITEMAP_NS);
        $xpath->registerNamespace('x', SitemapXml::XHTML_NS);
        $xpath->registerNamespace('i', SitemapXml::IMAGE_NS);

        return $xpath;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutWhatAPageDoesNotHave(): void
    {
        $xpath = self::xpath(SitemapXml::urlset([new SitemapUrl('https://example.test/contact')]));

        static::assertSame(
            [['https://example.test/contact'], []],
            [self::values($xpath, query: '//s:url/s:loc'), self::values($xpath, query: '//s:url/*[not(self::s:loc)]')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsEachSitemapInTheIndex(): void
    {
        $xpath = self::xpath(SitemapXml::index([
            new SitemapLink(
                'https://example.test/sitemaps/section-news-1.xml',
                new DateTimeImmutable('2026-11-01T09:30:00+11:00'),
            ),
            new SitemapLink('https://example.test/sitemaps/singles-1.xml'),
        ]));

        static::assertSame(
            [
                ['https://example.test/sitemaps/section-news-1.xml', 'https://example.test/sitemaps/singles-1.xml'],
                ['2026-11-01T09:30:00+11:00'],
            ],
            [
                self::values($xpath, query: '/s:sitemapindex/s:sitemap/s:loc'),
                self::values($xpath, query: '//s:sitemap/s:lastmod'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function writesAPageWithEverythingTheProtocolAllowsInOrder(): void
    {
        $xpath = self::xpath(SitemapXml::urlset([new SitemapUrl(
            'https://example.test/projects/church-house?a=1&b=2',
            new DateTimeImmutable('2026-01-02T03:04:05+00:00'),
            [
                new Alternate('en-au', 'https://example.test/projects/church-house'),
                new Alternate('x-default', 'https://example.test/'),
            ],
            ['https://cdn.example.test/church.jpg'],
            new SitemapRules(true, 0.8, ChangeFrequency::Weekly),
        )]));

        static::assertSame(
            [
                ['loc', 'lastmod', 'changefreq', 'priority', 'link', 'link', 'image'],
                ['https://example.test/projects/church-house?a=1&b=2'],
                ['0.8'],
                ['en-au', 'x-default'],
                ['https://cdn.example.test/church.jpg'],
            ],
            [
                self::names($xpath, query: '/s:urlset/s:url/*'),
                self::values($xpath, query: '//s:url/s:loc'),
                self::values($xpath, query: '//s:url/s:priority'),
                self::values($xpath, query: '//s:url/x:link[@rel="alternate"]/@hreflang'),
                self::values($xpath, query: '//s:url/i:image/i:loc'),
            ],
        );
    }
}
