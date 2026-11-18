<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\ChainResolver;
use parallelogram\seo\meta\ElementInput;
use parallelogram\seo\meta\ElementResolver;
use parallelogram\seo\meta\ElementSource;
use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\NoFields;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\ResolvedElement;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\meta\Texts;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
use parallelogram\seo\test\TestAsset\Fake\ArrayFields;
use parallelogram\seo\test\TestAsset\Fake\PlaceholderPatterns;
use parallelogram\seo\test\TestAsset\Fake\UrlSocialImages;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ElementResolver::class)]
#[CoversClass(ElementInput::class)]
#[CoversClass(ElementSource::class)]
#[CoversClass(ResolvedElement::class)]
#[CoversClass(OverrideValues::class)]
#[CoversClass(Texts::class)]
#[CoversClass(Indexing::class)]
#[CoversClass(Links::class)]
#[CoversClass(NoFields::class)]
#[UsesClass(ChainResolver::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Chains::class)]
#[UsesClass(Profile::class)]
#[UsesClass(ProfileKey::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(SocialImage::class)]
#[Group('unit')]
final class ElementResolverTest extends TestCase
{
    private static function resolver(): ElementResolver
    {
        return new ElementResolver(new PlaceholderPatterns(), new UrlSocialImages([404]));
    }

    private static function site(): SiteValues
    {
        return new SiteValues('IF Architecture', 'Architecture and interiors.', 1);
    }

    #[Test]
    public function appliesThePatternsToWhatTheFallbacksFound(): void
    {
        $profile = ProfileFactory::chains(['seoTitle', 'title'], ['summary']);
        $fields  = new ArrayFields(['title' => 'Church House', 'summary' => 'A church, now a home.']);
        $site    = new SiteValues('IF', patterns: new Patterns('{title} – {siteName}', '{description} {siteName}'));

        $resolved = self::resolver()->resolve(new ElementInput($site, new ElementSource(null, $fields), $profile));

        static::assertSame(['Church House – IF', 'A church, now a home. IF'], [
            $resolved->title,
            $resolved->description,
        ]);
    }

    #[Test]
    public function dropsAnImageThatCannotBeShown(): void
    {
        $resolved = self::resolver()->resolve(new ElementInput(new SiteValues(defaultImageId: 404)));

        static::assertNull($resolved->image);
    }

    #[Test]
    public function fallsBackToTheUnpatternedTextWhenAPatternGivesNothing(): void
    {
        $site     = new SiteValues('IF', 'Site description', patterns: new Patterns(' ', ''));
        $resolved = self::resolver()->resolve(new ElementInput($site, new ElementSource(null, new ArrayFields([
            'title' => 'Home',
        ]))));

        static::assertSame(['Home', 'Site description'], [$resolved->title, $resolved->description]);
    }

    #[Test]
    public function givesNoDescriptionOrImageWhenNothingHasOne(): void
    {
        $resolved = self::resolver()->resolve(new ElementInput(new SiteValues('IF')));

        static::assertSame([null, null], [$resolved->description, $resolved->image]);
    }

    #[Test]
    public function keepsTheOverridesAndLinksForTheRequestStage(): void
    {
        $overrides = new OverrideValues(
            indexing: new Indexing(noindex: true),
            canonical: 'https://example.test/c',
        );
        $links    = new Links('https://example.test/a', []);
        $resolved = self::resolver()
            ->resolve(
                new ElementInput(self::site(), new ElementSource(null, new NoFields(), $links), overrides: $overrides),
            );

        static::assertSame([$overrides, $links], [$resolved->overrides, $resolved->links]);
    }

    #[Test]
    public function letsTheEditorOverrideTheFallbacks(): void
    {
        $overrides = new OverrideValues(new Texts('Custom title', 'Custom description'), imageId: 7);
        $fields    = new ArrayFields(['title' => 'Church House'], ['hero' => 3]);
        $resolved  = self::resolver()
            ->resolve(new ElementInput(
                self::site(),
                new ElementSource(null, $fields),
                ProfileFactory::chains(['title'], ['title'], ['hero']),
                $overrides,
            ));

        static::assertSame(
            ['Custom title | IF Architecture', 'Custom description', 'https://example.test/7.jpg'],
            [$resolved->title, $resolved->description, $resolved->image?->url],
        );
    }

    #[Test]
    public function usesTheSiteDefaultsWithoutAProfile(): void
    {
        $resolved = self::resolver()->resolve(new ElementInput(self::site(), new ElementSource(null, new ArrayFields([
            'title' => 'Church House',
        ]))));

        static::assertSame(
            ['Church House | IF Architecture', 'Architecture and interiors.', 'https://example.test/1.jpg'],
            [$resolved->title, $resolved->description, $resolved->image?->url],
        );
    }

    #[Test]
    public function usesTheSiteNameForPagesWithoutATitle(): void
    {
        static::assertSame(
            'IF Architecture | IF Architecture',
            self::resolver()->resolve(new ElementInput(self::site()))->title,
        );
    }
}
