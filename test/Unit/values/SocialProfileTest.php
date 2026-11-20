<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;
use function array_unique;
use function count;

/**
 * @internal
 */
#[CoversClass(SocialProfile::class)]
#[CoversClass(SocialNetwork::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class SocialProfileTest extends TestCase
{
    /**
     * @return array<string, array{string, SocialNetwork}>
     */
    public static function provideAddresses(): array
    {
        return [
            'Facebook'        => ['https://www.facebook.com/if', SocialNetwork::Facebook],
            'Facebook mobile' => ['https://m.facebook.com/if', SocialNetwork::Facebook],
            'Instagram'       => ['https://INSTAGRAM.com/if', SocialNetwork::Instagram],
            'LinkedIn'        => ['https://au.linkedin.com/company/if', SocialNetwork::Other],
            'LinkedIn www'    => ['https://www.linkedin.com/company/if', SocialNetwork::LinkedIn],
            'Twitter'         => ['https://mobile.twitter.com/if', SocialNetwork::X],
            'YouTube short'   => ['https://youtu.be/abc', SocialNetwork::YouTube],
            'TikTok'          => ['https://www.tiktok.com/@if', SocialNetwork::TikTok],
            'Pinterest AU'    => ['https://pinterest.com.au/if', SocialNetwork::Pinterest],
            'Threads'         => ['https://www.threads.net/@if', SocialNetwork::Threads],
            'Bluesky'         => ['https://bsky.app/profile/if', SocialNetwork::Bluesky],
            'not an address'  => ['instagram.com/if', SocialNetwork::Other],
            'somewhere else'  => ['https://houzz.com/if', SocialNetwork::Other],
        ];
    }

    /**
     * @return array<string, array{SocialNetwork, string, string}>
     */
    public static function provideHandles(): array
    {
        return [
            'X'               => [SocialNetwork::X, 'https://x.com/ifarch', '@ifarch'],
            'with an at sign' => [SocialNetwork::X, 'https://twitter.com/@ifarch/', '@ifarch'],
            'with a query'    => [SocialNetwork::X, 'https://x.com/ifarch?lang=en', '@ifarch'],
            'an intent link'  => [SocialNetwork::X, 'https://x.com/intent/follow', ''],
            'too long'        => [SocialNetwork::X, 'https://x.com/abcdefghijklmnopq', ''],
            'another network' => [SocialNetwork::Instagram, 'https://instagram.com/ifarch', ''],
        ];
    }

    #[Test]
    #[DataProvider('provideHandles')]
    public function findsTheXHandleInAnXAddress(SocialNetwork $network, string $url, string $handle): void
    {
        static::assertSame($handle, (new SocialProfile($network, $url))->xHandle());
    }

    #[Test]
    public function labelsEveryNetworkDifferently(): void
    {
        $labels = array_map(static fn(SocialNetwork $network): string => $network->label(), SocialNetwork::cases());

        static::assertCount(count(SocialNetwork::cases()), array_unique($labels));
    }

    #[Test]
    public function readsARowAndRecognisesTheNetworkWhenNoneIsGiven(): void
    {
        static::assertEquals(
            [
                new SocialProfile(SocialNetwork::Instagram, 'https://instagram.com/if'),
                new SocialProfile(SocialNetwork::Facebook, 'https://instagram.com/if', 'Mine'),
                null,
            ],
            [
                SocialProfile::fromArray(['url' => ' https://instagram.com/if ', 'type' => 'myspace']),
                SocialProfile::fromArray([
                    'url'   => 'https://instagram.com/if',
                    'type'  => 'facebook',
                    'label' => ' Mine ',
                ]),
                SocialProfile::fromArray(['url' => '  ', 'type' => 'facebook']),
            ],
        );
    }

    #[Test]
    #[DataProvider('provideAddresses')]
    public function recognisesTheNetworkFromTheAddress(string $url, SocialNetwork $network): void
    {
        static::assertSame($network, SocialNetwork::detect($url));
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $profile = new SocialProfile(SocialNetwork::Other, 'https://houzz.com/if', 'Houzz');

        static::assertEquals($profile, SocialProfile::fromArray($profile->toArray()));
    }

    #[Test]
    public function takesOnlyWebAddresses(): void
    {
        static::assertSame([true, true, false, false], [
            (new SocialProfile(SocialNetwork::Other, 'https://houzz.com/if'))->hasValidUrl(),
            (new SocialProfile(SocialNetwork::Other, 'http://houzz.com'))->hasValidUrl(),
            (new SocialProfile(SocialNetwork::Other, 'houzz.com/if'))->hasValidUrl(),
            (new SocialProfile(SocialNetwork::Other, 'https://houzz .com'))->hasValidUrl(),
        ]);
    }

    #[Test]
    public function warnsOnlyWhenTheAddressIsOnAnotherNetwork(): void
    {
        static::assertSame([true, true, false, false], [
            (new SocialProfile(SocialNetwork::Facebook, 'https://instagram.com/if'))->isMismatched(),
            (new SocialProfile(SocialNetwork::Facebook, 'https://houzz.com/if'))->isMismatched(),
            (new SocialProfile(SocialNetwork::Facebook, 'https://fb.com/if'))->isMismatched(),
            (new SocialProfile(SocialNetwork::Other, 'https://instagram.com/if'))->isMismatched(),
        ]);
    }
}
