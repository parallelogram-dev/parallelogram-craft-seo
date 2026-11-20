<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function array_key_exists;
use function in_array;

/**
 * What the tracking page shows for a site: its tracker rows for the page's
 * script, and the consent choices filtered to what those trackers need.
 *
 * @api
 */
final readonly class TrackingPage
{
    /**
     * @param string|null $notLiveIn The current environment when it isn't the live one, or null on the live site.
     */
    public function __construct(
        public Tracking $tracking,
        public TrackerTypes $types,
        public bool $useParallelogramJs,
        public ?string $notLiveIn = null,
    ) {}

    /**
     * The consent categories the site's trackers need.
     *
     * @return list<string>
     */
    public function categories(): array
    {
        return ConsentPresets::categoriesOf($this->tracking->trackers($this->types));
    }

    /**
     * What the page's script needs: the kinds of tracker, the site's rows
     * (with whether each ID is invalid) and the flags its notes depend on.
     *
     * @return array{types: list<array<string, mixed>>, rows: list<array{type: string, id: string, invalid: bool}>, flags: array{consentEnabled: bool, useParallelogramJs: bool, live: bool, environment: string}}
     */
    public function payload(): array
    {
        $invalid = $this->tracking->invalid($this->types);
        $rows    = [];

        foreach ($this->tracking->entries as $entry) {
            $rows[] = [
                'type'    => $entry->type,
                'id'      => $entry->id,
                'invalid' => in_array($entry, $invalid, strict: true),
            ];
        }

        return [
            'types' => $this->types->toClient(),
            'rows'  => $rows,
            'flags' => [
                'consentEnabled'     => $this->tracking->consent->enabled,
                'useParallelogramJs' => $this->useParallelogramJs,
                'live'               => null === $this->notLiveIn,
                'environment'        => $this->notLiveIn ?? '',
            ],
        ];
    }

    /**
     * The site's preset among the choices a site gets, or Custom.
     */
    public function preset(): string
    {
        $preset = $this->tracking->consent->preset();

        return array_key_exists($preset, ConsentPresets::siteChoices()) ? $preset : ConsentPresets::CUSTOM;
    }

    /**
     * The consent types the trackers need, so only those are offered under
     * Custom.
     *
     * @return list<string>
     */
    public function shownTypes(): array
    {
        return ConsentPresets::typesFor($this->categories());
    }
}
