<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use function mb_strlen;

/**
 * What the SEO field's preview shows: the page's search result and social
 * card as the page will output them, with the title and description lengths
 * measured against the configured limits.
 *
 * @api
 */
final class Preview
{
    public const string EMPTY = 'empty';

    public const string LONG = 'long';

    public const string OK = 'ok';

    /**
     * @return array{title: string, titleLength: int, titleLimit: int, titleState: string, description: string, descriptionLength: int, descriptionLimit: int, descriptionState: string, url: string|null, robots: string, share: array{title: string, description: string, image: string|null}}
     */
    public static function of(Meta $meta, int $titleLimit, int $descriptionLimit): array
    {
        $description = $meta->description ?? '';
        $share       = $meta->openGraph->share;

        return [
            'title'             => $meta->title,
            'titleLength'       => mb_strlen($meta->title),
            'titleLimit'        => $titleLimit,
            'titleState'        => self::state($meta->title, $titleLimit),
            'description'       => $description,
            'descriptionLength' => mb_strlen($description),
            'descriptionLimit'  => $descriptionLimit,
            'descriptionState'  => self::state($description, $descriptionLimit),
            'url'               => $meta->links->url,
            'robots'            => $meta->robots,
            'share'             => [
                'title'       => $share->title,
                'description' => $share->description ?? '',
                'image'       => $share->image?->url,
            ],
        ];
    }

    /**
     * Whether a text is missing, too long for the limit, or fine.
     */
    public static function state(string $text, int $limit): string
    {
        $length = mb_strlen($text);

        return match (true) {
            0 === $length    => self::EMPTY,
            $length > $limit => self::LONG,
            default          => self::OK,
        };
    }
}
