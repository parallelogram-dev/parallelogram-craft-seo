<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

/**
 * The common schema.org types for the organisation behind a site, for the
 * CP's picker, and which of them are kinds of LocalBusiness (so get an
 * address, phone, email and opening hours in JSON-LD). Other types can be
 * typed in; they aren't treated as local businesses.
 *
 * @api
 */
final class OrganizationTypes
{
    public const string GROUP_LOCAL = 'Local businesses';

    public const string GROUP_ORGANISATIONS = 'Organisations';

    /**
     * Type => [label, description, local business?].
     */
    private const array TYPES = [
        'Organization' => ['Organisation', 'Any organisation: the general choice when nothing below fits.', false],
        'Corporation'  => ['Corporation', 'A company, especially a listed one.', false],
        'NGO'          => ['Non-profit (NGO)', 'A non-governmental, non-profit organisation.', false],
        'EducationalOrganization'     => ['Educational organisation', 'A school, college or university.', false],
        'GovernmentOrganization'      => ['Government organisation', 'A government department or agency.', false],
        'NewsMediaOrganization'       => ['News media', 'A newspaper, magazine or broadcaster.', false],
        'PerformingGroup'             => ['Performing group', 'A band, theatre company or orchestra.', false],
        'SportsOrganization'          => ['Sports organisation', 'A club, team or league.', false],
        'LocalBusiness'               => [
            'Local business',
            'A business with a physical place customers visit or are served from.',
            true,
        ],
        'ProfessionalService'         => [
            'Professional service',
            'Professionals such as architects, designers and consultants.',
            true,
        ],
        'LegalService'                => ['Legal service', 'A law firm or legal practice.', true],
        'FinancialService'            => ['Financial service', 'An accountant, bank or financial adviser.', true],
        'RealEstateAgent'             => ['Real estate agent', 'A real estate agency.', true],
        'HomeAndConstructionBusiness' => [
            'Home and construction',
            'Builders, electricians, plumbers and other trades.',
            true,
        ],
        'GeneralContractor'           => ['General contractor', 'A building or construction contractor.', true],
        'Store'                       => ['Shop', 'A retail shop.', true],
        'FurnitureStore'              => ['Furniture shop', 'A shop selling furniture.', true],
        'HomeGoodsStore'              => ['Homewares shop', 'A shop selling homewares.', true],
        'FoodEstablishment'           => ['Food and drink', 'Any place serving food or drink.', true],
        'Restaurant'                  => ['Restaurant', 'A restaurant.', true],
        'CafeOrCoffeeShop'            => ['Café', 'A café or coffee shop.', true],
        'BarOrPub'                    => ['Bar or pub', 'A bar or pub.', true],
        'Winery'                      => ['Winery', 'A winery or cellar door.', true],
        'LodgingBusiness'             => ['Accommodation', 'A hotel, motel, B&B or other accommodation.', true],
        'Hotel'                       => ['Hotel', 'A hotel.', true],
        'HealthAndBeautyBusiness'     => ['Health and beauty', 'A salon, spa or beauty business.', true],
        'MedicalBusiness'             => ['Medical practice', 'A clinic or medical practice.', true],
        'Dentist'                     => ['Dentist', 'A dental practice.', true],
        'EntertainmentBusiness'       => ['Entertainment', 'A gallery, cinema or other entertainment venue.', true],
        'ArtGallery'                  => ['Art gallery', 'A commercial art gallery.', true],
        'SportsActivityLocation'      => ['Sports venue', 'A gym, pool or other sports venue.', true],
        'TravelAgency'                => ['Travel agency', 'A travel agency.', true],
        'EmploymentAgency'            => ['Employment agency', 'A recruitment or employment agency.', true],
    ];

    public static function isLocalBusiness(string $type): bool
    {
        return self::TYPES[$type][2] ?? false;
    }

    /**
     * The types that are kinds of LocalBusiness, so the CP can show the
     * business details only for them.
     *
     * @return list<string>
     */
    public static function localTypes(): array
    {
        $types = [];

        foreach (self::TYPES as $type => [, , $local]) {
            if (! $local) {
                continue;
            }

            $types[] = $type;
        }

        return $types;
    }

    /**
     * The types for the CP's picker, grouped into organisations and local
     * businesses.
     *
     * @return list<array{value: string, label: string, description: string, group: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::TYPES as $type => [$label, $description, $local]) {
            $options[] = [
                'value'       => $type,
                'label'       => $label,
                'description' => $description,
                'group'       => $local ? self::GROUP_LOCAL : self::GROUP_ORGANISATIONS,
            ];
        }

        return $options;
    }
}
