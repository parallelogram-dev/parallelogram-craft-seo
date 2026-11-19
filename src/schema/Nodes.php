<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use parallelogram\seo\meta\SocialImage;

use function array_filter;

/**
 * Small helpers for building JSON-LD nodes.
 *
 * @internal
 */
final class Nodes
{
    /**
     * The node without null, empty-string or empty-list values.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    public static function compact(array $node): array
    {
        return array_filter($node, static fn(mixed $value): bool => null !== $value && '' !== $value && [] !== $value);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function image(?SocialImage $image): ?array
    {
        return (
            null === $image
                ? null
                : self::compact([
                    '@type'  => 'ImageObject',
                    'url'    => $image->url,
                    'width'  => $image->width,
                    'height' => $image->height,
                ])
        );
    }

    /**
     * A reference to another node.
     *
     * @return array{'@id': string}
     */
    public static function ref(string $id): array
    {
        return ['@id' => $id];
    }
}
