<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * One tracker on a site: its provider and the id the vendor gave it.
 *
 * @api
 */
final readonly class Tracker
{
    public function __construct(
        public Provider $provider,
        public string $id,
    ) {}

    /**
     * The DeferTracker config for this tracker.
     *
     * @return array<string, string>
     */
    public function config(): array
    {
        return [$this->provider->idKey($this->id) => $this->id];
    }

    /**
     * The DeferTracker config with the consent category the tracker waits
     * for, when it has one.
     *
     * @return array<string, string>
     */
    public function configWithConsent(): array
    {
        $category = $this->provider->category();

        return null === $category ? $this->config() : $this->config() + ['consent' => $category];
    }
}
