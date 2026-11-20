<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Presence::class)]
#[UsesClass(Read::class)]
#[UsesClass(SocialNetwork::class)]
#[UsesClass(SocialProfile::class)]
#[Group('unit')]
final class PresenceTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideSearchUrls(): array
    {
        return [
            'none'               => ['', false],
            'without a term'     => ['https://example.test/search', false],
            'with the term'      => ['https://example.test/search?q={search_term_string}', true],
            'with another token' => ['https://example.test/search?q={query}', false],
        ];
    }

    #[Test]
    public function findsTheXHandleInTheFirstXProfile(): void
    {
        static::assertSame(['@ifarch', ''], [
            (new Presence([
                new SocialProfile(SocialNetwork::Instagram, 'https://instagram.com/if'),
                new SocialProfile(SocialNetwork::X, 'https://x.com/intent/follow'),
                new SocialProfile(SocialNetwork::X, 'https://x.com/ifarch'),
            ]))->xHandle(),
            (new Presence())->xHandle(),
        ]);
    }

    #[Test]
    #[DataProvider('provideSearchUrls')]
    public function offersSearchOnlyWhenTheUrlSaysWhereTheQueryGoes(string $url, bool $search): void
    {
        static::assertSame($search, (new Presence(searchUrl: $url))->hasSearch());
    }

    #[Test]
    public function readsEarlierUrlsFromAList(): void
    {
        static::assertEquals(
            new Presence([new SocialProfile(SocialNetwork::Facebook, 'https://facebook.com/if')]),
            Presence::fromArray(['sameAs' => ['https://facebook.com/if']]),
        );
    }

    #[Test]
    public function readsProfileRowsThenEarlierUrlsOnePerLine(): void
    {
        static::assertEquals(
            new Presence([
                new SocialProfile(SocialNetwork::Other, 'https://houzz.com/if', 'Houzz'),
                new SocialProfile(SocialNetwork::Instagram, 'https://www.instagram.com/if'),
                new SocialProfile(SocialNetwork::LinkedIn, 'https://www.linkedin.com/company/if'),
            ]),
            Presence::fromArray([
                'profiles' => [
                    ['type' => 'other', 'label' => 'Houzz', 'url' => 'https://houzz.com/if'],
                    ['url' => ''],
                    'x',
                ],
                'sameAs'   => "https://www.instagram.com/if\r\n\n  https://www.linkedin.com/company/if  \n",
            ]),
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $presence = new Presence(
            [new SocialProfile(SocialNetwork::Other, 'https://houzz.com/if', 'Houzz')],
            'https://example.test/search?q={search_term_string}',
        );

        static::assertEquals($presence, Presence::fromArray($presence->toArray()));
    }

    #[Test]
    public function sendsOnlyWebAddressesToSameAs(): void
    {
        static::assertSame(
            ['https://instagram.com/if'],
            (new Presence([
                new SocialProfile(SocialNetwork::Instagram, 'https://instagram.com/if'),
                new SocialProfile(SocialNetwork::Facebook, 'facebook.com/if'),
            ]))->sameAs(),
        );
    }
}
