<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function trim;

/**
 * A local business's address, phone, email and opening hours. They're
 * output in JSON-LD only when the organisation's type is a kind of
 * LocalBusiness ({@see OrganizationTypes::isLocalBusiness()}).
 *
 * @api
 */
final readonly class Business
{
    /**
     * @param list<OpeningHours> $hours
     */
    public function __construct(
        public Address $address = new Address(),
        public string $phone = '',
        public string $email = '',
        public array $hours = [],
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            Address::fromArray(Read::array($data['address'] ?? null)),
            trim(Read::string($data['phone'] ?? null)),
            trim(Read::string($data['email'] ?? null)),
            OpeningHours::listFrom($data['hours'] ?? null),
        );
    }

    /**
     * The details for the Organization node: `address`, `telephone`,
     * `email` and `openingHoursSpecification`, each only when given.
     *
     * @return array<string, mixed>
     */
    public function schema(): array
    {
        $hours = [];

        foreach ($this->hours as $row) {
            $hours[] = $row->toSchema();
        }

        $details = [
            'address'                   => $this->address->toSchema(),
            'telephone'                 => '' === $this->phone ? null : $this->phone,
            'email'                     => '' === $this->email ? null : $this->email,
            'openingHoursSpecification' => [] === $hours ? null : $hours,
        ];
        $given = [];

        foreach ($details as $key => $value) {
            if (null === $value) {
                continue;
            }

            $given[$key] = $value;
        }

        return $given;
    }

    /**
     * @return array{address: array{street: string, locality: string, region: string, postcode: string, country: string}, phone: string, email: string, hours: list<array{days: list<string>, opens: string, closes: string}>}
     */
    public function toArray(): array
    {
        $hours = [];

        foreach ($this->hours as $row) {
            $hours[] = $row->toArray();
        }

        return [
            'address' => $this->address->toArray(),
            'phone'   => $this->phone,
            'email'   => $this->email,
            'hours'   => $hours,
        ];
    }
}
