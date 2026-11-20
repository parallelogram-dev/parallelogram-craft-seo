<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use function array_key_exists;
use function implode;

/**
 * What the site values page needs about a site's organisation: the
 * repeater rows and choices for social profiles and opening hours, and
 * which profiles need fixing.
 *
 * @api
 */
final readonly class ValuesForm
{
    public function __construct(
        public Identity $identity,
    ) {}

    /**
     * The checks on the site's social profiles.
     */
    public function checks(): ProfileChecks
    {
        return new ProfileChecks($this->identity->presence->profiles);
    }

    /**
     * Days choices for the opening hours rows, including any saved
     * combination the usual choices don't cover.
     *
     * @return list<array{value: string, label: string}>
     */
    public function dayOptions(): array
    {
        $choices = Days::choices();

        foreach ($this->identity->business->hours as $hours) {
            $value = implode(',', $hours->days);

            if (! array_key_exists($value, $choices)) {
                $choices[$value] = implode(', ', $hours->days);
            }
        }

        $options = [];

        foreach ($choices as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * @return list<array{days: string, opens: string, closes: string}>
     */
    public function hourRows(): array
    {
        $rows = [];

        foreach ($this->identity->business->hours as $hours) {
            $rows[] = $hours->toRow();
        }

        return $rows;
    }

    /**
     * The networks' hosts by network, for the page's script to recognise
     * pasted addresses (`profiles.js`).
     *
     * @return array<string, list<string>>
     */
    public function networkHosts(): array
    {
        $hosts = [];

        foreach (SocialNetwork::cases() as $network) {
            $hosts[$network->value] = $network->hosts();
        }

        return $hosts;
    }

    /**
     * Network choices for the profile rows.
     *
     * @return list<array{value: string, label: string}>
     */
    public function networkOptions(): array
    {
        $options = [];

        foreach (SocialNetwork::cases() as $network) {
            $options[] = ['value' => $network->value, 'label' => $network->label()];
        }

        return $options;
    }

    /**
     * @return list<array{type: string, label: string, url: string}>
     */
    public function profileRows(): array
    {
        $rows = [];

        foreach ($this->identity->presence->profiles as $profile) {
            $rows[] = $profile->toArray();
        }

        return $rows;
    }
}
