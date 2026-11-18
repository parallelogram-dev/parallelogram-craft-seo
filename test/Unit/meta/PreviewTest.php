<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\OpenGraph;
use parallelogram\seo\meta\Preview;
use parallelogram\seo\meta\Share;
use parallelogram\seo\meta\SocialImage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Preview::class)]
#[UsesClass(Links::class)]
#[UsesClass(Meta::class)]
#[UsesClass(OpenGraph::class)]
#[UsesClass(Share::class)]
#[UsesClass(SocialImage::class)]
#[Group('unit')]
final class PreviewTest extends TestCase
{
    /**
     * @return array<string, array{string, int, string}>
     */
    public static function stateProvider(): array
    {
        return [
            'empty'                  => ['', 10, Preview::EMPTY],
            'within the limit'       => ['Church', 10, Preview::OK],
            'exactly the limit'      => ['Church Hou', 10, Preview::OK],
            'over the limit'         => ['Church House', 10, Preview::LONG],
            'multibyte at the limit' => ['Café – Bar', 10, Preview::OK],
        ];
    }

    private static function meta(?string $description, ?SocialImage $image, ?string $shareDescription): Meta
    {
        return new Meta(
            'Church House | IF',
            $description,
            'index, follow',
            new Links('https://example.com/church-house'),
            new OpenGraph('website', 'IF', 'en_AU', new Share('Church House', $shareDescription, $image)),
        );
    }

    #[Test]
    public function describesTheSearchResultAndSocialCard(): void
    {
        static::assertSame(
            [
                'title'             => 'Church House | IF',
                'titleLength'       => 17,
                'titleLimit'        => 60,
                'titleState'        => Preview::OK,
                'description'       => 'A church made a home.',
                'descriptionLength' => 21,
                'descriptionLimit'  => 20,
                'descriptionState'  => Preview::LONG,
                'url'               => 'https://example.com/church-house',
                'robots'            => 'index, follow',
                'share'             => [
                    'title'       => 'Church House',
                    'description' => 'Shared.',
                    'image'       => 'https://example.com/social.jpg',
                ],
            ],
            Preview::of(
                self::meta(
                    'A church made a home.',
                    new SocialImage('https://example.com/social.jpg'),
                    shareDescription: 'Shared.',
                ),
                titleLimit: 60,
                descriptionLimit: 20,
            ),
        );
    }

    #[Test]
    #[DataProvider('stateProvider')]
    public function measuresTextAgainstItsLimit(string $text, int $limit, string $state): void
    {
        static::assertSame($state, Preview::state($text, $limit));
    }

    #[Test]
    public function showsMissingDescriptionsAndImagesAsEmpty(): void
    {
        $preview = Preview::of(
            self::meta(
                description: null,
                image: null,
                shareDescription: null,
            ),
            titleLimit: 60,
            descriptionLimit: 155,
        );

        static::assertSame(
            ['', Preview::EMPTY, '', null],
            [
                $preview['description'],
                $preview['descriptionState'],
                $preview['share']['description'],
                $preview['share']['image'],
            ],
        );
    }
}
