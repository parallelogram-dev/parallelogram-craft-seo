<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Days;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\OpeningHours;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\ProfileChecks;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;
use parallelogram\seo\values\ValuesForm;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_keys;
use function array_slice;
use function count;

/**
 * @internal
 */
#[CoversClass(ValuesForm::class)]
#[CoversClass(ProfileChecks::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(Days::class)]
#[UsesClass(Identity::class)]
#[UsesClass(OpeningHours::class)]
#[UsesClass(Presence::class)]
#[UsesClass(SocialNetwork::class)]
#[UsesClass(SocialProfile::class)]
#[Group('unit')]
final class ValuesFormTest extends TestCase
{
    /**
     * @param list<SocialProfile> $profiles
     * @param list<OpeningHours> $hours
     */
    private static function formWith(array $profiles = [], array $hours = []): ValuesForm
    {
        return new ValuesForm(new Identity(
            presence: new Presence($profiles),
            business: new Business(hours: $hours),
        ));
    }

    #[Test]
    public function addsSavedDayCombinationsTheChoicesLack(): void
    {
        $form = self::formWith(hours: [
            new OpeningHours(['Monday', 'Wednesday'], '09:00', '17:00'),
            new OpeningHours(['Saturday', 'Sunday'], '10:00', '14:00'),
        ]);

        static::assertSame(
            [
                count(Days::choices()) + 1,
                ['value' => 'Monday,Wednesday', 'label' => 'Monday, Wednesday'],
                [
                    ['days' => 'Monday,Wednesday', 'opens' => '09:00', 'closes' => '17:00'],
                    ['days' => 'Saturday,Sunday', 'opens' => '10:00', 'closes' => '14:00'],
                ],
            ],
            [count($form->dayOptions()), array_slice($form->dayOptions(), -1)[0] ?? null, $form->hourRows()],
        );
    }

    #[Test]
    public function checksTheProfilesAddressesAndNetworks(): void
    {
        $checks = self::formWith(profiles: [
            new SocialProfile(SocialNetwork::Facebook, 'https://instagram.com/if'),
            new SocialProfile(SocialNetwork::X, 'https://houzz.com/if'),
            new SocialProfile(SocialNetwork::Instagram, 'instagram.com/if'),
            new SocialProfile(SocialNetwork::Other, 'https://houzz.com/if'),
        ])->checks();

        static::assertSame(
            [
                ['instagram.com/if'],
                [
                    'The Facebook profile’s address looks like Instagram’s.',
                    'The X (Twitter) profile’s address isn’t on X (Twitter).',
                    'The Instagram profile’s address isn’t on Instagram.',
                ],
            ],
            [$checks->invalidUrls(), $checks->mismatchNotes()],
        );
    }

    #[Test]
    public function listsEveryNetworkWithItsHosts(): void
    {
        $form = self::formWith();

        static::assertSame(
            [
                array_column($form->networkOptions(), 'value'),
                ['instagram.com'],
                'Bluesky',
            ],
            [
                array_keys($form->networkHosts()),
                $form->networkHosts()['instagram'] ?? null,
                $form->networkOptions()[8]['label'] ?? null,
            ],
        );
    }

    #[Test]
    public function writesProfilesAsRepeaterRows(): void
    {
        static::assertSame(
            [['type' => 'other', 'label' => 'Houzz', 'url' => 'https://houzz.com/if']],
            self::formWith(profiles: [new SocialProfile(SocialNetwork::Other, 'https://houzz.com/if', 'Houzz')])
                ->profileRows(),
        );
    }
}
