<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use parallelogram\seo\support\Read;

use function array_keys;
use function strtoupper;
use function trim;

/**
 * Consent defaults for some regions, sent as a separate
 * `gtag('consent', 'default', { …, region: [...] })` call. Google applies the
 * most specific region that matches a visitor.
 *
 * The CP edits them as rows of one country and a preset
 * ({@see ConsentPresets}).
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
     * Reads a saved group (`regions` and `states`) or a CP row (`region`
     * and `preset`).
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $row = trim(Read::string($data['region'] ?? null));

        if ('' !== $row) {
            return new self(
                [strtoupper($row)],
                ConsentPresets::states(Read::string($data['preset'] ?? null, default: ConsentPresets::ASK)),
            );
        }

        $regions = [];

        foreach (Read::strings($data['regions'] ?? null) as $region) {
            $regions[] = strtoupper($region);
        }

        return new self($regions, Consent::states(Read::map($data['states'] ?? null)));
    }

    /**
     * Groups and rows from a list, leaving out any without a region or a
     * known consent type.
     *
     * @return list<self>
     */
    public static function listFrom(mixed $value): array
    {
        $regions = [];
        $list    = Read::array($value);

        foreach (array_keys($list) as $key) {
            $region = self::fromArray(Read::array($list[$key] ?? null));

            if ([] === $region->regions || [] === $region->states) {
                continue;
            }

            $regions[] = $region;
        }

        return $regions;
    }

    /**
     * The preset closest to these states, for the CP's rows: Allow
     * everything when advertising is granted, Allow analytics when only
     * analytics is, and Ask first otherwise.
     */
    public function preset(): string
    {
        $granted = fn(string $type): bool => Consent::GRANTED === ($this->states[$type] ?? Consent::DENIED);

        return match (true) {
            $granted('ad_storage')        => ConsentPresets::ALL,
            $granted('analytics_storage') => ConsentPresets::ANALYTICS,
            default                       => ConsentPresets::ASK,
        };
    }

    /**
     * @return array{regions: list<string>, states: array<string, string>}
     */
    public function toArray(): array
    {
        return ['regions' => $this->regions, 'states' => $this->states];
    }

    /**
     * One CP row per region, each with the closest preset.
     *
     * @return list<array{region: string, preset: string}>
     */
    public function toRows(): array
    {
        $rows = [];

        foreach ($this->regions as $region) {
            $rows[] = ['region' => $region, 'preset' => $this->preset()];
        }

        return $rows;
    }
}
