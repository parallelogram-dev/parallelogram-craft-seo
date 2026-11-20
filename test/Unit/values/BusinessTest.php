<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Days;
use parallelogram\seo\values\OpeningHours;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Business::class)]
#[CoversClass(Address::class)]
#[UsesClass(Days::class)]
#[UsesClass(OpeningHours::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class BusinessTest extends TestCase
{
    #[Test]
    public function describesEverythingForAFullBusiness(): void
    {
        $business = new Business(
            new Address('1 Main St', 'Perth', 'WA', '6000', 'AU'),
            '+61 8 9000 0000',
            'hello@example.test',
            [new OpeningHours(['Saturday'], '10:00', '14:00')],
        );

        static::assertSame(
            [
                'address'                   => [
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => '1 Main St',
                    'addressLocality' => 'Perth',
                    'addressRegion'   => 'WA',
                    'postalCode'      => '6000',
                    'addressCountry'  => 'AU',
                ],
                'telephone'                 => '+61 8 9000 0000',
                'email'                     => 'hello@example.test',
                'openingHoursSpecification' => [[
                    '@type'     => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Saturday'],
                    'opens'     => '10:00',
                    'closes'    => '14:00',
                ]],
            ],
            $business->schema(),
        );
    }

    #[Test]
    public function describesOnlyTheDetailsGiven(): void
    {
        static::assertSame(
            [
                [],
                [
                    'address'   => ['@type' => 'PostalAddress', 'addressLocality' => 'Perth', 'addressCountry' => 'AU'],
                    'telephone' => '+61 8 9000 0000',
                ],
            ],
            [
                (new Business())->schema(),
                (new Business(new Address(
                    locality: 'Perth',
                    country: 'AU',
                ), phone: '+61 8 9000 0000'))->schema(),
            ],
        );
    }

    #[Test]
    public function knowsWhenAnAddressIsEmpty(): void
    {
        static::assertSame([true, false], [(new Address())->isEmpty(), (new Address(postcode: '6000'))->isEmpty()]);
    }

    #[Test]
    public function readsAFormTrimmingEachDetail(): void
    {
        static::assertEquals(
            new Business(new Address(street: '1 Main St'), 'tel', 'mail', [new OpeningHours(
                ['Monday'],
                '09:00',
                '17:00',
            )]),
            Business::fromArray([
                'address' => ['street' => ' 1 Main St '],
                'phone'   => ' tel ',
                'email'   => ' mail ',
                'hours'   => [['days' => 'Monday', 'opens' => '9:00', 'closes' => '17:00']],
            ]),
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $business = new Business(
            new Address('1 Main St', 'Perth', 'WA', '6000', 'AU'),
            '+61 8 9000 0000',
            'hello@example.test',
            [new OpeningHours(['Monday', 'Tuesday'], '09:00', '17:00')],
        );

        static::assertEquals([$business, new Business()], [
            Business::fromArray($business->toArray()),
            Business::fromArray([]),
        ]);
    }
}
