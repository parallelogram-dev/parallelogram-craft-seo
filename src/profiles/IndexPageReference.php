<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use function ltrim;
use function parse_url;
use function preg_match;
use function str_starts_with;
use function strtolower;
use function trim;

use const PHP_URL_PATH;

/**
 * What a profile's stored index page points at. It is written in the value
 * format of Craft's Link field, with UIDs so project config stays portable
 * between environments:
 *
 * - `{entry:<uid>:url}` or `{category:<uid>:url}` for an element
 * - an address, root-relative (`/projects`) or absolute
 *
 * Older values still read: an element's bare UID, a URI relative to the site
 * (`projects`), and a Link reference by ID (`{entry:12@1:url}`).
 *
 * @api
 */
final readonly class IndexPageReference
{
    public const string UID = 'uid';

    public const string ID = 'id';

    public const string URI = 'uri';

    private const string UUID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

    /**
     * @param self::UID|self::ID|self::URI $kind
     */
    private function __construct(
        public string $kind,
        public string $value,
    ) {}

    /**
     * Whether the stored reference is an address rather than an element,
     * written as one (absolute, or root-relative).
     */
    public static function isAddress(string $reference): bool
    {
        $reference = trim($reference);

        return str_starts_with($reference, '/') || 1 === preg_match('#^https?://#i', $reference);
    }

    /**
     * Null for a blank reference.
     */
    public static function parse(string $reference): ?self
    {
        $reference = trim($reference);

        if ('' === $reference) {
            return null;
        }

        $match = [];

        if (1 === preg_match('/^\{[a-z]\w*:(' . self::UUID . ')(?:@\d+)?:url\}$/i', $reference, $match)) {
            return new self(self::UID, strtolower($match[1] ?? ''));
        }

        if (1 === preg_match('/^\{[a-z]\w*:(\d+)(?:@\d+)?:url\}$/i', $reference, $match)) {
            return new self(self::ID, $match[1] ?? '');
        }

        if (1 === preg_match('/^' . self::UUID . '$/i', $reference)) {
            return new self(self::UID, strtolower($reference));
        }

        return new self(self::URI, self::path($reference));
    }

    /**
     * The URI relative to the site: an absolute address's path, without the
     * slashes around it.
     */
    private static function path(string $reference): string
    {
        $path = 1 === preg_match('#^https?://#i', $reference)
            ? (string) parse_url($reference, PHP_URL_PATH)
            : $reference;

        return trim(ltrim($path, characters: '/'), characters: '/');
    }
}
