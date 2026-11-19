<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\values\Identity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Identity::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class IdentityTest extends TestCase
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
    public function fallsBackToAnOrganizationWithNothingElse(): void
    {
        static::assertEquals(new Identity(), Identity::fromArray(['type' => '', 'logoId' => 'x', 'sameAs' => 3]));
    }

    #[Test]
    #[DataProvider('provideSearchUrls')]
    public function offersSearchOnlyWhenTheUrlSaysWhereTheQueryGoes(string $url, bool $search): void
    {
        static::assertSame($search, (new Identity(searchUrl: $url))->hasSearch());
    }

    #[Test]
    public function readsProfileUrlsOnePerLine(): void
    {
        static::assertSame(
            ['https://www.instagram.com/if', 'https://www.linkedin.com/company/if'],
            Identity::fromArray([
                'sameAs' => "https://www.instagram.com/if\r\n\n  https://www.linkedin.com/company/if  \n",
            ])->sameAs,
        );
    }

    #[Test]
    public function roundTripsThroughAnArray(): void
    {
        $data = [
            'type'      => 'LocalBusiness',
            'name'      => 'IF Architecture Pty Ltd',
            'logoId'    => 7,
            'sameAs'    => ['https://www.instagram.com/if'],
            'searchUrl' => 'https://example.test/search?q={search_term_string}',
        ];

        static::assertSame($data, Identity::fromArray($data)->toArray());
    }
}
