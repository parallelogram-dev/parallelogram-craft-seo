<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\ProfileWarnings;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ProfileWarnings::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Chains::class)]
#[UsesClass(Listing::class)]
#[UsesClass(Profile::class)]
#[UsesClass(ProfileKey::class)]
#[UsesClass(SitemapRules::class)]
#[Group('unit')]
final class ProfileWarningsTest extends TestCase
{
    /**
     * @return array<string, array{bool|null, string}>
     */
    public static function provideSitemapRules(): array
    {
        return [
            'listed'    => [true, 'Listed'],
            'left out'  => [false, 'Left out'],
            'inherited' => [null, 'Same as the entry type'],
        ];
    }

    /**
     * @return array<string, array{Profile, array{image: bool, description: bool}, list<string>}>
     */
    public static function provideWarnings(): array
    {
        $atDefaults = ProfileFactory::chains(['title'], ['summary', Chain::DEFAULT], ['hero', Chain::DEFAULT]);
        $fieldsOnly = ProfileFactory::chains(['title'], ['summary'], ['hero']);
        $empty      = ProfileFactory::chains(['title'], [], []);

        return [
            'ends at unset defaults'      => [
                $atDefaults,
                ['image' => false, 'description' => false],
                ['Default image not set', 'Default description not set'],
            ],
            'ends at defaults that exist' => [$atDefaults, ['image' => true, 'description' => true], []],
            'never reaches a default'     => [$fieldsOnly, ['image' => false, 'description' => false], []],
            'empty lists use defaults'    => [
                $empty,
                ['image' => false, 'description' => true],
                ['Default image not set'],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSitemapRules')]
    public function describesHowPagesAppearInTheSitemap(?bool $include, string $words): void
    {
        $profile = ProfileFactory::listing(
            new ProfileKey(ProfileTarget::Section, 's1'),
            new Listing('', new SitemapRules($include)),
        );

        static::assertSame($words, ProfileWarnings::sitemap($profile));
    }

    /**
     * @param array{image: bool, description: bool} $defaults
     * @param list<string> $warnings
     */
    #[Test]
    #[DataProvider('provideWarnings')]
    public function warnsWhenAListEndsAtADefaultNobodySet(Profile $profile, array $defaults, array $warnings): void
    {
        static::assertSame($warnings, ProfileWarnings::for($profile, $defaults));
    }
}
