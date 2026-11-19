<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\models\Site;
use InvalidArgumentException;
use JsonException;
use parallelogram\seo\rootfiles\RootFileBodiesInterface;
use parallelogram\seo\rootfiles\RootFileEditor;
use parallelogram\seo\rootfiles\RootFileTransfer;
use parallelogram\seo\values\SiteValuesEditor;
use parallelogram\seo\values\SiteValuesRepositoryInterface;
use parallelogram\seo\values\ValuesTransfer;

/**
 * Exports every site's values, and imports them by site handle.
 *
 * @internal
 */
final readonly class ValuesPorter
{
    /**
     * @param list<Site> $sites
     */
    public function __construct(
        private array $sites,
        private SiteValuesRepositoryInterface $repository,
        private SiteValuesEditor $editor,
        private RootFileBodiesInterface $bodies,
        private RootFileEditor $rootFiles,
    ) {}

    /**
     * @throws JsonException
     */
    public function export(): string
    {
        $values = [];
        $bodies = [];

        foreach ($this->sites as $site) {
            $values[(string) $site->handle] = $this->repository->forSite((int) $site->id);
            $bodies[(string) $site->handle] = $this->bodies->forSite((int) $site->id);
        }

        return ValuesTransfer::export($values, $bodies);
    }

    /**
     * Saves the values and root-file bodies of each site in the export that
     * exists here. Bodies the export doesn't mention are left alone.
     *
     * @return list<string> Handles in the export that match no site here, and were skipped.
     *
     * @throws InvalidArgumentException When the JSON isn't a values export.
     */
    public function import(string $json): array
    {
        $skipped = [];
        $bodies  = RootFileTransfer::fromExport($json);

        foreach (ValuesTransfer::import($json) as $handle => $values) {
            $site = $this->site($handle);

            if (null === $site) {
                $skipped[] = $handle;

                continue;
            }

            $this->editor->save((int) $site->id, $values);

            foreach ($bodies[$handle] ?? [] as $file => $body) {
                $this->rootFiles->save((int) $site->id, $file, $body);
            }
        }

        return $skipped;
    }

    private function site(string $handle): ?Site
    {
        foreach ($this->sites as $site) {
            if ($handle === $site->handle) {
                return $site;
            }
        }

        return null;
    }
}
