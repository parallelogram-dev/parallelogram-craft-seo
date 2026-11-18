<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\models\Site;
use InvalidArgumentException;
use JsonException;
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
    ) {}

    /**
     * @throws JsonException
     */
    public function export(): string
    {
        $values = [];

        foreach ($this->sites as $site) {
            $values[(string) $site->handle] = $this->repository->forSite((int) $site->id);
        }

        return ValuesTransfer::export($values);
    }

    /**
     * Saves the values of each site in the export that exists here.
     *
     * @return list<string> Handles in the export that match no site here, and were skipped.
     *
     * @throws InvalidArgumentException When the JSON isn't a values export.
     */
    public function import(string $json): array
    {
        $skipped = [];

        foreach (ValuesTransfer::import($json) as $handle => $values) {
            $site = $this->site($handle);

            if (null === $site) {
                $skipped[] = $handle;

                continue;
            }

            $this->editor->save((int) $site->id, $values);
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
