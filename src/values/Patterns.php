<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

/**
 * A site's title and description patterns, in Craft's object-template
 * syntax. `{title}` and `{description}` are what the fallbacks found,
 * `{siteName}` is the site name, and anything else is read from the element,
 * e.g. `{section.name}`.
 *
 * @api
 */
final readonly class Patterns
{
    public const string DEFAULT_DESCRIPTION = '{description}';

    public const string DEFAULT_TITLE = '{title} | {siteName}';

    public function __construct(
        public string $title = self::DEFAULT_TITLE,
        public string $description = self::DEFAULT_DESCRIPTION,
    ) {}
}
