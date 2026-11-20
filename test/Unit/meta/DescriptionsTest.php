<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\ChainResolver;
use parallelogram\seo\meta\Descriptions;
use parallelogram\seo\meta\ElementInput;
use parallelogram\seo\meta\ElementSource;
use parallelogram\seo\meta\Excerpt;
use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\NoFields;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\ResolvedDescription;
use parallelogram\seo\meta\Texts;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
use parallelogram\seo\test\TestAsset\Fake\ArrayFields;
use parallelogram\seo\test\TestAsset\Fake\PlaceholderPatterns;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/**
 * @internal
 */
#[CoversClass(Descriptions::class)]
#[CoversClass(ResolvedDescription::class)]
#[UsesClass(Excerpt::class)]
#[UsesClass(ChainResolver::class)]
#[UsesClass(ElementInput::class)]
#[UsesClass(ElementSource::class)]
#[UsesClass(OverrideValues::class)]
#[UsesClass(Texts::class)]
#[UsesClass(Indexing::class)]
#[UsesClass(Links::class)]
#[UsesClass(NoFields::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Chains::class)]
#[UsesClass(Profile::class)]
#[UsesClass(ProfileKey::class)]
#[UsesClass(ProfileTarget::class)]
#[UsesClass(Listing::class)]
#[UsesClass(SitemapRules::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Defaults::class)]
#[UsesClass(Identity::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(Consent::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(Presence::class)]
#[Group('unit')]
final class DescriptionsTest extends TestCase
{
    private static function input(
        ?string $typed = null,
        string $pattern = '{description}',
        ?string $summary = null,
    ): ElementInput {
        return new ElementInput(
            new SiteValues('IF', new Defaults(), new Patterns(description: $pattern)),
            new ElementSource(fields: new ArrayFields(['summary' => $summary ?? self::long()])),
            ProfileFactory::chains(['title'], ['summary']),
            new OverrideValues(new Texts(description: $typed)),
        );
    }

    private static function long(): string
    {
        return str_repeat('A church in the hills, now a family home. ', times: 10);
    }

    #[Test]
    public function givesNothingWhenNoFallbackHasText(): void
    {
        $input = new ElementInput(
            new SiteValues('IF'),
            new ElementSource(fields: new ArrayFields([])),
            ProfileFactory::chains(['title'], ['summary']),
        );

        static::assertEquals(new ResolvedDescription(), (new Descriptions(new PlaceholderPatterns()))->resolve($input));
    }

    #[Test]
    public function keepsTheDescriptionWhenThePatternGivesNothing(): void
    {
        $resolved = (new Descriptions(new PlaceholderPatterns()))->resolve(self::input(
            pattern: '',
            summary: 'A home.',
        ));

        static::assertSame('A home.', $resolved->text);
    }

    #[Test]
    public function shortensADescriptionFromTheFieldsAfterItsPattern(): void
    {
        $resolved = (new Descriptions(new PlaceholderPatterns(), limit: 40))->resolve(self::input(
            pattern: '{description} | {siteName}',
        ));

        static::assertSame(
            ['A church in the hills, now a family…', 'A church in the hills, now a family…'],
            [$resolved->text, $resolved->entity],
        );
    }

    #[Test]
    public function usesATypedDescriptionAsTyped(): void
    {
        $resolved = (new Descriptions(new PlaceholderPatterns(), limit: 40))->resolve(self::input(
            self::long(),
            pattern: '{description}!',
        ));

        static::assertSame([self::long() . '!', self::long()], [$resolved->text, $resolved->entity]);
    }
}
