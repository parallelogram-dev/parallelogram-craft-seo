<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use function array_filter;
use function htmlspecialchars;
use function implode;

use const ENT_HTML5;
use const ENT_QUOTES;
use const ENT_SUBSTITUTE;

/**
 * Renders a page's meta as HTML for the document head: title, description,
 * robots, canonical, hreflang links, Open Graph and Twitter card tags.
 * Empty values are left out.
 *
 * @api
 */
final class MetaRenderer
{
    public static function render(Meta $meta): string
    {
        $graph = $meta->openGraph;
        $share = $graph->share;
        $image = $share->image;
        $links = [];

        foreach ($meta->links->alternates as $alternate) {
            $links[] = self::alternate($alternate);
        }

        $lines = [
            '<title>' . self::escape($meta->title) . '</title>',
            self::named('description', $meta->description),
            self::named('robots', $meta->robots),
            self::canonical($meta->links->url),
            ...$links,
            self::property('og:type', $graph->type),
            self::property('og:site_name', $graph->siteName),
            self::property('og:title', $share->title),
            self::property('og:description', $share->description),
            self::property('og:url', $meta->links->url),
            self::property('og:locale', $graph->locale),
            self::property('og:image', $image?->url),
            self::property('og:image:width', self::number($image?->width)),
            self::property('og:image:height', self::number($image?->height)),
            self::property('og:image:alt', $image?->alt),
            self::named('twitter:card', null === $image ? 'summary' : 'summary_large_image'),
            self::named('twitter:title', $share->title),
            self::named('twitter:description', $share->description),
            self::named('twitter:image', $image?->url),
            self::named('twitter:image:alt', $image?->alt),
        ];

        return implode("\n", array_filter($lines, static fn(string $line): bool => '' !== $line)) . "\n";
    }

    private static function alternate(Alternate $alternate): string
    {
        return (
            '<link rel="alternate" hreflang="'
                . self::escape($alternate->hreflang)
                . '" href="'
                . self::escape($alternate->url)
                . '">'
        );
    }

    private static function canonical(?string $url): string
    {
        return null === $url || '' === $url ? '' : '<link rel="canonical" href="' . self::escape($url) . '">';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, encoding: 'UTF-8');
    }

    private static function named(string $name, ?string $content): string
    {
        return null === $content || '' === $content
            ? ''
            : '<meta name="' . $name . '" content="' . self::escape($content) . '">';
    }

    private static function number(?int $value): ?string
    {
        return null === $value ? null : (string) $value;
    }

    private static function property(string $property, ?string $content): string
    {
        return null === $content || '' === $content
            ? ''
            : '<meta property="' . $property . '" content="' . self::escape($content) . '">';
    }
}
