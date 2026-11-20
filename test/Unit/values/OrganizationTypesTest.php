<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\values\OrganizationTypes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_filter;
use function array_keys;
use function in_array;

/**
 * @internal
 */
#[CoversClass(OrganizationTypes::class)]
#[Group('unit')]
final class OrganizationTypesTest extends TestCase
{
    #[Test]
    public function describesEachType(): void
    {
        $options = OrganizationTypes::options();

        static::assertSame(
            [false, false],
            [
                in_array('', array_column($options, 'label'), strict: true),
                in_array('', array_column($options, 'description'), strict: true),
            ],
        );
    }

    #[Test]
    public function groupsOrganisationsApartFromLocalBusinesses(): void
    {
        $options = OrganizationTypes::options();
        $local   = array_keys(array_filter(
            array_column($options, column_key: 'group', index_key: 'value'),
            static fn(string $group): bool => OrganizationTypes::GROUP_LOCAL === $group,
        ));

        static::assertSame(
            [OrganizationTypes::localTypes(), 'Organization', 'Organisations'],
            [$local, $options[0]['value'] ?? null, $options[0]['group'] ?? null],
        );
    }

    #[Test]
    public function knowsWhichTypesAreLocalBusinesses(): void
    {
        static::assertSame([true, true, false, false], [
            OrganizationTypes::isLocalBusiness('LocalBusiness'),
            OrganizationTypes::isLocalBusiness('ProfessionalService'),
            OrganizationTypes::isLocalBusiness('Corporation'),
            OrganizationTypes::isLocalBusiness('MyOwnType'),
        ]);
    }
}
