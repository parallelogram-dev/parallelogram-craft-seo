<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function trim;

/**
 * A business's street address, for its JSON-LD PostalAddress.
 *
 * @api
 */
final readonly class Address
{
    public function __construct(
        public string $street = '',
        public string $locality = '',
        public string $region = '',
        public string $postcode = '',
        public string $country = '',
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            trim(Read::string($data['street'] ?? null)),
            trim(Read::string($data['locality'] ?? null)),
            trim(Read::string($data['region'] ?? null)),
            trim(Read::string($data['postcode'] ?? null)),
            trim(Read::string($data['country'] ?? null)),
        );
    }

    public function isEmpty(): bool
    {
        return [] === $this->filled();
    }

    /**
     * @return array{street: string, locality: string, region: string, postcode: string, country: string}
     */
    public function toArray(): array
    {
        return [
            'street'   => $this->street,
            'locality' => $this->locality,
            'region'   => $this->region,
            'postcode' => $this->postcode,
            'country'  => $this->country,
        ];
    }

    /**
     * The schema.org PostalAddress, or null when nothing is filled in.
     *
     * @return array<string, string>|null
     */
    public function toSchema(): ?array
    {
        $filled = $this->filled();

        return [] === $filled ? null : ['@type' => 'PostalAddress', ...$filled];
    }

    /**
     * @return array<string, string>
     */
    private function filled(): array
    {
        $parts = [
            'streetAddress'   => $this->street,
            'addressLocality' => $this->locality,
            'addressRegion'   => $this->region,
            'postalCode'      => $this->postcode,
            'addressCountry'  => $this->country,
        ];
        $filled = [];

        foreach ($parts as $key => $value) {
            if ('' === $value) {
                continue;
            }

            $filled[$key] = $value;
        }

        return $filled;
    }
}
