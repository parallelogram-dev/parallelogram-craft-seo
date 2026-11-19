<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use parallelogram\craftkit\cache\InvalidatorInterface;

/**
 * Saves or resets a site's root-file body and purges only what was rendered
 * from that file for that site.
 *
 * @api
 */
final readonly class RootFileEditor
{
    public function __construct(
        private RootFileBodiesInterface $bodies,
        private InvalidatorInterface $invalidator,
    ) {}

    public function reset(int $siteId, string $handle): void
    {
        $this->bodies->reset($siteId, $handle);
        $this->invalidator->invalidate([RootFile::tag($handle, $siteId)]);
    }

    public function save(int $siteId, string $handle, string $body): void
    {
        $this->bodies->save($siteId, $handle, $body);
        $this->invalidator->invalidate([RootFile::tag($handle, $siteId)]);
    }
}
