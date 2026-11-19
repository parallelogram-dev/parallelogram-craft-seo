<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * The request a page is rendered for, and the site settings that shape its
 * meta.
 *
 * @api
 */
final readonly class PageContext
{
    /**
     * @param string $language The site language, e.g. `en-AU`.
     * @param bool $live Whether this is the live environment, where pages may be indexed.
     * @param list<string> $canonicalParams Query parameters kept in the canonical URL.
     * @param bool $error Whether the page is an error page (a 4xx or 5xx response), which is never indexed.
     */
    public function __construct(
        public PageRequest $request,
        public string $language = 'en',
        public bool $live = false,
        public array $canonicalParams = ['page'],
        public bool $error = false,
    ) {}
}
