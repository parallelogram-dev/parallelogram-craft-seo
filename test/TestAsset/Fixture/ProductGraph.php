<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fixture;

/**
 * The JSON-LD graph expected for the Church House page as a Product with an
 * offer, on the site with a full identity (see
 * {@see \parallelogram\seo\test\TestAsset\Factory\GraphFactory}). Written by
 * hand from schema.org's Organization, WebSite, WebPage, BreadcrumbList and
 * Product definitions and Google's structured-data guidelines.
 *
 * @internal
 */
final class ProductGraph
{
    private const string PAGE = 'https://example.test/projects/church-house';

    /**
     * @return list<array<string, mixed>>
     */
    public static function expected(): array
    {
        $image = [
            '@type'  => 'ImageObject',
            'url'    => 'https://example.test/church.jpg',
            'width'  => 1200,
            'height' => 630,
        ];

        return [
            [
                '@type'  => 'ProfessionalService',
                '@id'    => 'https://example.test/#organization',
                'name'   => 'IF Architecture',
                'url'    => 'https://example.test/',
                'logo'   => [
                    '@type'  => 'ImageObject',
                    'url'    => 'https://example.test/logo.png',
                    'width'  => 400,
                    'height' => 120,
                ],
                'sameAs' => ['https://www.instagram.com/ifarchitecture'],
            ],
            [
                '@type'           => 'WebSite',
                '@id'             => 'https://example.test/#website',
                'url'             => 'https://example.test/',
                'name'            => 'IF Architecture',
                'inLanguage'      => 'en-AU',
                'publisher'       => ['@id' => 'https://example.test/#organization'],
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => [
                        '@type'       => 'EntryPoint',
                        'urlTemplate' => 'https://example.test/search?q={search_term_string}',
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type'              => 'WebPage',
                '@id'                => self::PAGE . '#webpage',
                'url'                => self::PAGE,
                'name'               => 'Church House | IF Architecture',
                'description'        => 'A church, now a home.',
                'inLanguage'         => 'en-AU',
                'isPartOf'           => ['@id' => 'https://example.test/#website'],
                'primaryImageOfPage' => $image,
                'breadcrumb'         => ['@id' => self::PAGE . '#breadcrumb'],
                'mainEntity'         => ['@id' => self::PAGE . '#primary'],
            ],
            [
                '@type'           => 'BreadcrumbList',
                '@id'             => self::PAGE . '#breadcrumb',
                'itemListElement' => [
                    [
                        '@type'    => 'ListItem',
                        'position' => 1,
                        'name'     => 'IF Architecture',
                        'item'     => 'https://example.test/',
                    ],
                    [
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => 'Projects',
                        'item'     => 'https://example.test/projects',
                    ],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => 'Church House', 'item' => self::PAGE],
                ],
            ],
            [
                '@type'            => 'Product',
                '@id'              => self::PAGE . '#primary',
                'name'             => 'Church House',
                'description'      => 'A church, now a home.',
                'url'              => self::PAGE,
                'image'            => $image,
                'mainEntityOfPage' => ['@id' => self::PAGE . '#webpage'],
                'offers'           => ['@type' => 'Offer', 'price' => '1200', 'priceCurrency' => 'AUD'],
            ],
        ];
    }
}
