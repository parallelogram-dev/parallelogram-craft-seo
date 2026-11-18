<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\support\Read;

use function filter_var;
use function in_array;
use function parse_url;
use function strtolower;
use function trim;

use const FILTER_VALIDATE_BOOLEAN;
use const FILTER_VALIDATE_URL;
use const PHP_URL_SCHEME;

/**
 * Converts the SEO field's stored or posted data to and from override
 * values. Empty text means "use the fallbacks", so it's kept as null.
 *
 * @api
 */
final class OverrideData
{
    /**
     * Whether a canonical override is acceptable: empty, or an absolute
     * http(s) URL.
     */
    public static function canonicalIsValid(?string $url): bool
    {
        if (null === $url) {
            return true;
        }

        $scheme = strtolower(Read::string(parse_url($url, PHP_URL_SCHEME)));

        return false !== filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], strict: true);
    }

    /**
     * Reads the field's data from the database (where the image is an ID) or
     * from a form post (where it's a list of selected IDs).
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): OverrideValues
    {
        return new OverrideValues(
            new Texts(
                self::text($data['title'] ?? null),
                self::text($data['description'] ?? null),
                self::text($data['ogTitle'] ?? null),
                self::text($data['ogDescription'] ?? null),
            ),
            Read::int($data['image'] ?? null) ?? Read::int(Read::array($data['image'] ?? null)[0] ?? null),
            new Indexing(
                self::flag($data['noindex'] ?? null),
                self::flag($data['nofollow'] ?? null),
                self::flag($data['excludeFromSitemap'] ?? null),
            ),
            self::text($data['canonical'] ?? null),
        );
    }

    /**
     * Whether nothing is overridden.
     */
    public static function isEmpty(OverrideValues $values): bool
    {
        return self::toArray($values) === self::toArray(new OverrideValues());
    }

    /**
     * @return array{title: string|null, description: string|null, ogTitle: string|null, ogDescription: string|null, image: int|null, noindex: bool, nofollow: bool, excludeFromSitemap: bool, canonical: string|null}
     */
    public static function toArray(OverrideValues $values): array
    {
        return [
            'title'              => $values->texts->title,
            'description'        => $values->texts->description,
            'ogTitle'            => $values->texts->ogTitle,
            'ogDescription'      => $values->texts->ogDescription,
            'image'              => $values->imageId,
            'noindex'            => $values->indexing->noindex,
            'nofollow'           => $values->indexing->nofollow,
            'excludeFromSitemap' => $values->indexing->excludeFromSitemap,
            'canonical'          => $values->canonical,
        ];
    }

    private static function flag(mixed $value): bool
    {
        return filter_var(Read::scalar($value), FILTER_VALIDATE_BOOLEAN);
    }

    private static function text(mixed $value): ?string
    {
        $text = trim(Read::scalar($value));

        return '' === $text ? null : $text;
    }
}
