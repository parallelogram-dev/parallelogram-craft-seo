<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

/**
 * The root-file bodies sites have saved. A file without a saved body uses
 * its default; a saved empty body means the site doesn't serve it.
 *
 * @api
 */
interface RootFileBodiesInterface
{
    /**
     * The site's saved body, or null when it hasn't saved one.
     */
    public function find(int $siteId, string $handle): ?string;

    /**
     * Every body the site has saved, by file handle.
     *
     * @return array<string, string>
     */
    public function forSite(int $siteId): array;

    /**
     * Forgets the site's body, so the file's default applies again.
     */
    public function reset(int $siteId, string $handle): void;

    public function save(int $siteId, string $handle, string $body): void;
}
