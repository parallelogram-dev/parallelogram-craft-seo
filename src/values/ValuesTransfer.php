<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use InvalidArgumentException;
use JsonException;
use parallelogram\seo\support\Read;

use function array_keys;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * The JSON format for moving site values between environments, keyed by
 * site handle so it doesn't depend on database IDs.
 *
 * Default image IDs are carried as they are, so they only point at the same
 * image where the asset IDs match (a database copied from production does).
 * Each site's saved root-file bodies travel with it under `rootFiles`, by
 * file handle; an empty body means the site doesn't serve that file.
 *
 * @api
 */
final class ValuesTransfer
{
    public const int VERSION = 1;

    /**
     * @throws InvalidArgumentException When the text isn't valid JSON.
     */
    public static function decode(string $json): mixed
    {
        try {
            return json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException(
                "The file isn't valid JSON: {$exception->getMessage()}",
                previous: $exception,
            );
        }
    }

    /**
     * @param array<string, SiteValues> $sites Values by site handle.
     * @param array<string, array<string, string>> $rootFiles Saved root-file bodies by site handle, then file handle.
     *
     * @throws JsonException When a value can't be encoded.
     */
    public static function export(array $sites, array $rootFiles = []): string
    {
        $data = [];

        foreach ($sites as $handle => $values) {
            $data[$handle] = $values->toArray() + ['rootFiles' => $rootFiles[$handle] ?? []];
        }

        return json_encode(
            ['version' => self::VERSION, 'sites' => $data],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    /**
     * @return array<string, SiteValues> Values by site handle.
     *
     * @throws InvalidArgumentException When the JSON isn't an export of this version.
     */
    public static function import(string $json): array
    {
        $data = Read::array(self::decode($json));

        if (self::VERSION !== ($data['version'] ?? null) || ! is_array($data['sites'] ?? null)) {
            throw new InvalidArgumentException('The file is not a Parallelogram SEO values export (version 1).');
        }

        $entries = $data['sites'];
        $sites   = [];

        foreach (array_keys($entries) as $handle) {
            if (! is_string($handle) || ! is_array($entries[$handle] ?? null)) {
                throw new InvalidArgumentException('Each site in the export must be an object keyed by site handle.');
            }

            $sites[$handle] = SiteValues::fromArray(Read::array($entries[$handle]));
        }

        return $sites;
    }
}
