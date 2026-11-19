<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use parallelogram\seo\support\Read;

use function array_map;
use function count;
use function end;
use function explode;
use function implode;
use function in_array;
use function preg_replace;
use function str_contains;
use function strtolower;
use function ucfirst;

/**
 * What the graph needs to know about schema.org types: which describe the
 * page itself, which are articles, what type a nested object gets, and how
 * to write an availability.
 *
 * @api
 */
final class SchemaTypes
{
    public const array ARTICLES = [
        'Article',
        'BlogPosting',
        'NewsArticle',
        'Report',
        'ScholarlyArticle',
        'TechArticle',
    ];

    /**
     * Types for nested objects made from property paths, e.g. `offers.price`
     * makes an `Offer`.
     */
    public const array NESTED = [
        'address'         => 'PostalAddress',
        'aggregateRating' => 'AggregateRating',
        'author'          => 'Person',
        'brand'           => 'Brand',
        'geo'             => 'GeoCoordinates',
        'offers'          => 'Offer',
    ];

    public const array PAGES = [
        'AboutPage',
        'CheckoutPage',
        'CollectionPage',
        'ContactPage',
        'FAQPage',
        'ItemPage',
        'MedicalWebPage',
        'ProfilePage',
        'QAPage',
        'RealEstateListing',
        'SearchResultsPage',
        'WebPage',
    ];

    public static function isArticle(string $type): bool
    {
        return in_array($type, self::ARTICLES, strict: true);
    }

    /**
     * Whether the type describes the page itself, so its properties go on
     * the WebPage node instead of a separate entity.
     */
    public static function isPage(string $type): bool
    {
        return in_array($type, self::PAGES, strict: true);
    }

    /**
     * A new nested object for the property, typed when its type is known.
     *
     * @return array<array-key, mixed>
     */
    public static function nested(string $property): array
    {
        $type = self::NESTED[$property] ?? null;

        return null === $type ? [] : ['@type' => $type];
    }

    /**
     * A value as schema.org expects it for the property: an availability
     * such as `in stock` or `out_of_stock` becomes its schema.org URL
     * (`https://schema.org/InStock`); everything else is unchanged.
     */
    public static function value(string $path, string $value): string
    {
        $parts = explode('.', $path);

        if ('availability' !== end($parts) || str_contains($value, '://')) {
            return $value;
        }

        $words = Read::strings(explode(
            ' ',
            (string) preg_replace('/[^A-Za-z0-9]+/', replacement: ' ', subject: $value),
        ));

        return 'https://schema.org/' . (count($words) < 2 ? ucfirst($value) : self::joined($words));
    }

    /**
     * @param list<string> $words
     */
    private static function joined(array $words): string
    {
        return implode('', array_map(static fn(string $word): string => ucfirst(strtolower($word)), $words));
    }
}
