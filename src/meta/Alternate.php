<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use function str_replace;
use function strtolower;

/**
 * Another language version of the page, for an hreflang link.
 *
 * @api
 */
final readonly class Alternate
{
    public const string X_DEFAULT = 'x-default';

    public function __construct(
        public string $hreflang,
        public string $url,
    ) {}

    /**
     * @param string $language A Craft site language, e.g. `en-AU`.
     */
    public static function forLanguage(string $language, string $url): self
    {
        return new self(
            strtolower(str_replace(
                search: '_',
                replace: '-',
                subject: $language,
            )),
            $url,
        );
    }
}
