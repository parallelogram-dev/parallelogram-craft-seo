<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use parallelogram\seo\support\Read;

use function array_keys;
use function explode;
use function implode;
use function strtoupper;
use function trim;

/**
 * Consent defaults for some regions, sent as a separate
 * `gtag('consent', 'default', { …, region: [...] })` call. Google applies the
 * most specific region that matches a visitor.
 *
 * @api
 */
final readonly class RegionConsent
{
    /**
     * @param list<string> $regions ISO 3166-1 alpha-2 countries or ISO 3166-2 subdivisions, e.g. `AU` or `US-CA`.
     * @param array<string, string> $states `granted` or `denied` by consent type.
     */
    public function __construct(
        public array $regions,
        public array $states,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $regions = [];

        foreach (Read::strings($data['regions'] ?? null) as $region) {
            $regions[] = strtoupper($region);
        }

        return new self($regions, Consent::states(Read::map($data['states'] ?? null)));
    }

    /**
     * Reads a line such as `AU, NZ: analytics_storage=granted, ad_storage=denied`,
     * or null when it names no regions or no known consent types.
     */
    public static function fromLine(string $line): ?self
    {
        $parts  = explode(':', $line, limit: 2);
        $states = [];

        foreach (Read::strings(explode(',', $parts[1] ?? '')) as $pair) {
            $bits                   = explode('=', $pair, limit: 2);
            $states[trim($bits[0])] = trim($bits[1] ?? '');
        }

        $region = self::fromArray(['regions' => explode(',', $parts[0]), 'states' => $states]);

        return [] === $region->regions || [] === $region->states ? null : $region;
    }

    /**
     * Regions from a list of arrays (export files) or text with one
     * {@see fromLine()} line per group of regions (the CP).
     *
     * @return list<self>
     */
    public static function listFrom(mixed $value): array
    {
        $regions = [];
        $list    = Read::array($value);

        foreach (array_keys($list) as $key) {
            $regions[] = self::fromArray(Read::array($list[$key] ?? null));
        }

        foreach (explode("\n", Read::string($value)) as $line) {
            $region = self::fromLine($line);

            if (null === $region) {
                continue;
            }

            $regions[] = $region;
        }

        return $regions;
    }

    /**
     * @return array{regions: list<string>, states: array<string, string>}
     */
    public function toArray(): array
    {
        return ['regions' => $this->regions, 'states' => $this->states];
    }

    /**
     * The line {@see fromLine()} reads.
     */
    public function toLine(): string
    {
        $pairs = [];

        foreach ($this->states as $type => $state) {
            $pairs[] = "{$type}={$state}";
        }

        return implode(', ', $this->regions) . ': ' . implode(', ', $pairs);
    }
}
