<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Days;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\OpeningHours;
use parallelogram\seo\values\OrganizationTypes;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Identity::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(Days::class)]
#[UsesClass(OpeningHours::class)]
#[UsesClass(OrganizationTypes::class)]
#[UsesClass(Presence::class)]
#[UsesClass(Read::class)]
#[UsesClass(SocialNetwork::class)]
#[UsesClass(SocialProfile::class)]
#[Group('unit')]
final class IdentityTest extends TestCase
{
    #[Test]
    public function fallsBackToAnOrganizationNamedAfterTheSite(): void
    {
        static::assertEquals(
            new Identity(),
            Identity::fromArray(['type' => ' ', 'name' => '  ', 'logoId' => 'x', 'sameAs' => 3]),
        );
    }

    #[Test]
    public function fillsTheSiteNameIntoItsName(): void
    {
        static::assertSame(
            ['IF Architecture', 'IF Architecture Pty Ltd', 'Acme'],
            [
                (new Identity())->organizationName('IF Architecture'),
                (new Identity(name: '{siteName} Pty Ltd'))->organizationName('IF Architecture'),
                (new Identity(name: 'Acme'))->organizationName('IF Architecture'),
            ],
        );
    }

    #[Test]
    public function knowsWhetherItIsALocalBusiness(): void
    {
        static::assertSame([false, true], [
            (new Identity())->isLocalBusiness(),
            (new Identity('ProfessionalService'))->isLocalBusiness(),
        ]);
    }

    #[Test]
    public function passesOnItsProfilesAndSearch(): void
    {
        $identity = new Identity(presence: new Presence(
            [new SocialProfile(SocialNetwork::Instagram, 'https://www.instagram.com/if')],
            'https://example.test/search?q={search_term_string}',
        ));

        static::assertSame([['https://www.instagram.com/if'], true], [$identity->sameAs(), $identity->hasSearch()]);
    }

    #[Test]
    public function readsATypeOfNoneAsAnOrganization(): void
    {
        static::assertSame(
            [Identity::DEFAULT_TYPE, Identity::DEFAULT_TYPE],
            [Identity::fromArray(['type' => 'none'])->type, Identity::fromArray(['type' => ' None '])->type],
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $data = [
            'type'      => 'LocalBusiness',
            'name'      => 'IF Architecture Pty Ltd',
            'logoId'    => 7,
            'profiles'  => [['type' => 'instagram', 'label' => '', 'url' => 'https://www.instagram.com/if']],
            'searchUrl' => 'https://example.test/search?q={search_term_string}',
            'business'  => (new Business(phone: '+61 8 9000 0000'))->toArray(),
        ];

        static::assertSame($data, Identity::fromArray($data)->toArray());
    }
}
