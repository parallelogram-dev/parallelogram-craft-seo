<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use InvalidArgumentException;
use parallelogram\seo\support\Read;
use parallelogram\seo\values\ValuesTransfer;

use function array_keys;
use function is_string;

/**
 * Reads the root-file bodies that travel with each site in a values export,
 * under `rootFiles`.
 *
 * @api
 */
final class RootFileTransfer
{
    /**
     * The saved bodies in an export, by site handle then file handle, empty
     * bodies included.
     *
     * @return array<string, array<string, string>>
     *
     * @throws InvalidArgumentException When the JSON isn't a values export.
     */
    public static function fromExport(string $json): array
    {
        $sites  = [];
        $states = Read::array(Read::array(ValuesTransfer::decode($json))['sites'] ?? null);

        foreach (array_keys(ValuesTransfer::import($json)) as $handle) {
            $sites[$handle] = self::bodies(Read::array(Read::array($states[$handle] ?? null)['rootFiles'] ?? null));
        }

        return $sites;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<string, string>
     */
    private static function bodies(array $data): array
    {
        $bodies = [];

        foreach (array_keys($data) as $file) {
            if (! is_string($file) || ! is_string($data[$file] ?? null)) {
                continue;
            }

            $bodies[$file] = Read::string($data[$file]);
        }

        return $bodies;
    }
}
