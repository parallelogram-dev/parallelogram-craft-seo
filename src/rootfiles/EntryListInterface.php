<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

/**
 * The only object root-file bodies can call a method on: `craft.entries()`,
 * which lists a section's indexable pages as plain values, so llms.txt can
 * link to them without bodies reaching Craft's element queries.
 *
 * @api
 */
interface EntryListInterface
{
    public const int MAX_LIMIT = 500;

    /**
     * The section's live entries with URLs, leaving out any that are
     * noindex or excluded from sitemaps, in the section's own order.
     *
     * @return list<array{title: string, url: string, description: string, updated: string}>
     */
    public function entries(string $section, int $limit = 100): array;
}
