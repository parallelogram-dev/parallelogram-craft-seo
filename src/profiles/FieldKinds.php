<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use function in_array;
use function strrchr;
use function substr;

/**
 * What kind of value a field holds, for offering it in a profile's fallback
 * lists: text for titles and descriptions, assets for images. Rich text
 * counts as text, since its markup is stripped when it's read.
 *
 * @api
 */
final class FieldKinds
{
    public const string ASSET = 'asset';

    public const string DATE = 'date';

    public const string NUMBER = 'number';

    public const string OTHER = 'other';

    public const string RELATION = 'relation';

    public const string TEXT = 'text';

    private const array BY_CLASS = [
        'Assets'       => self::ASSET,
        'Categories'   => self::RELATION,
        'Ckeditor'     => self::TEXT,
        'Date'         => self::DATE,
        'Dropdown'     => self::TEXT,
        'Email'        => self::TEXT,
        'Entries'      => self::RELATION,
        'Field'        => self::TEXT,
        'Money'        => self::NUMBER,
        'Number'       => self::NUMBER,
        'PlainText'    => self::TEXT,
        'Products'     => self::RELATION,
        'RadioButtons' => self::TEXT,
        'Redactor'     => self::TEXT,
        'Url'          => self::TEXT,
    ];

    /**
     * The kind for a field class, e.g. `craft\fields\PlainText` is text and
     * `craft\redactor\Field` (rich text) is too.
     */
    public static function of(string $class): string
    {
        $short = strrchr($class, needle: '\\');

        return self::BY_CLASS[false === $short ? $class : substr($short, offset: 1)] ?? self::OTHER;
    }

    /**
     * Whether a kind of value can fill a profile slot: `title` and
     * `description` take text (numbers and dates too, as text), `image`
     * takes assets, and `schema` takes anything.
     */
    public static function suits(string $slot, string $kind): bool
    {
        return match ($slot) {
            'image'  => self::ASSET === $kind,
            'schema' => true,
            default  => in_array($kind, [self::TEXT, self::NUMBER, self::DATE], strict: true),
        };
    }
}
