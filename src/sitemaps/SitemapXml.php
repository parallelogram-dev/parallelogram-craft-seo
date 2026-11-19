<?php

declare(strict_types=1);

namespace parallelogram\seo\sitemaps;

use DateTimeImmutable;
use DateTimeInterface;
use DOMDocument;
use DOMElement;
use DOMException;

use function assert;
use function number_format;

/**
 * Writes sitemaps and sitemap indexes in the sitemap protocol's XML, with
 * hreflang links (`xhtml:link`) and images (`image:image`).
 *
 * @api
 */
final class SitemapXml
{
    public const string IMAGE_NS = 'http://www.google.com/schemas/sitemap-image/1.1';

    public const string SITEMAP_NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public const string XHTML_NS = 'http://www.w3.org/1999/xhtml';

    private const string XMLNS_NS = 'http://www.w3.org/2000/xmlns/';

    /**
     * @param list<SitemapLink> $sitemaps
     *
     * @throws DOMException When an element can't be created.
     */
    public static function index(array $sitemaps): string
    {
        $document = self::document();
        $root     = self::append($document, $document, name: 'sitemapindex');

        foreach ($sitemaps as $sitemap) {
            $node = self::append($document, $root, name: 'sitemap');
            self::append($document, $node, name: 'loc', text: $sitemap->url);
            self::lastModified($document, $node, $sitemap->lastModified);
        }

        return (string) $document->saveXML();
    }

    /**
     * @param list<SitemapUrl> $urls
     *
     * @throws DOMException When an element can't be created.
     */
    public static function urlset(array $urls): string
    {
        $document = self::document();
        $root     = self::append($document, $document, name: 'urlset');
        $root->setAttributeNS(self::XMLNS_NS, qualifiedName: 'xmlns:xhtml', value: self::XHTML_NS);
        $root->setAttributeNS(self::XMLNS_NS, qualifiedName: 'xmlns:image', value: self::IMAGE_NS);

        foreach ($urls as $url) {
            self::url($document, $root, $url);
        }

        return (string) $document->saveXML();
    }

    /**
     * @throws DOMException
     */
    private static function append(
        DOMDocument $document,
        DOMDocument|DOMElement $parent,
        string $name,
        ?string $text = null,
        string $namespace = self::SITEMAP_NS,
    ): DOMElement {
        $node = $document->createElementNS($namespace, $name);
        assert($node instanceof DOMElement, description: 'DOM throws, rather than returning false, for a bad name.');

        if (null !== $text) {
            $node->appendChild($document->createTextNode($text));
        }

        $parent->appendChild($node);

        return $node;
    }

    private static function document(): DOMDocument
    {
        $document               = new DOMDocument('1.0', encoding: 'UTF-8');
        $document->formatOutput = true;

        return $document;
    }

    /**
     * @throws DOMException
     */
    private static function lastModified(DOMDocument $document, DOMElement $node, ?DateTimeImmutable $date): void
    {
        if (null !== $date) {
            self::append($document, $node, name: 'lastmod', text: $date->format(DateTimeInterface::ATOM));
        }
    }

    /**
     * @throws DOMException
     */
    private static function url(DOMDocument $document, DOMElement $root, SitemapUrl $url): void
    {
        $node = self::append($document, $root, name: 'url');
        self::append($document, $node, name: 'loc', text: $url->url);
        self::lastModified($document, $node, $url->lastModified);

        if (null !== $url->rules->changeFrequency) {
            self::append($document, $node, name: 'changefreq', text: $url->rules->changeFrequency->value);
        }

        if (null !== $url->rules->priority) {
            self::append($document, $node, name: 'priority', text: number_format($url->rules->priority, decimals: 1));
        }

        foreach ($url->alternates as $alternate) {
            $link = self::append($document, $node, name: 'xhtml:link', namespace: self::XHTML_NS);
            $link->setAttribute('rel', value: 'alternate');
            $link->setAttribute('hreflang', value: $alternate->hreflang);
            $link->setAttribute('href', value: $alternate->url);
        }

        foreach ($url->images as $image) {
            $wrapper = self::append($document, $node, name: 'image:image', namespace: self::IMAGE_NS);
            self::append($document, $wrapper, name: 'image:loc', text: $image, namespace: self::IMAGE_NS);
        }
    }
}
