<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\ChainResolver;
use parallelogram\seo\meta\Descriptions;
use parallelogram\seo\meta\ElementFacts;
use parallelogram\seo\meta\ElementInput;
use parallelogram\seo\meta\ElementResolver;
use parallelogram\seo\meta\ElementSource;
use parallelogram\seo\meta\Excerpt;
use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\NoFields;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\ResolvedDescription;
use parallelogram\seo\meta\ResolvedElement;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\meta\Texts;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\schema\Entity;
use parallelogram\seo\schema\EntityResolver;
use parallelogram\seo\schema\SchemaTypes;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
use parallelogram\seo\test\TestAsset\Fake\ArrayFields;
use parallelogram\seo\test\TestAsset\Fake\PlaceholderPatterns;
use parallelogram\seo\test\TestAsset\Fake\UrlSocialImages;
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
#[UsesClass(Listing::class)]
#[UsesClass(SitemapRules::class)]
#[UsesClass(ChainResolver::class)]
#[UsesClass(Descriptions::class)]
#[UsesClass(ResolvedDescription::class)]
#[UsesClass(Excerpt::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Chains::class)]
#[UsesClass(Profile::class)]
#[UsesClass(ProfileKey::class)]
#[UsesClass(ProfileTarget::class)]
#[UsesClass(SchemaMapping::class)]
#[UsesClass(Entity::class)]
#[UsesClass(EntityResolver::class)]
#[UsesClass(SchemaTypes::class)]
#[UsesClass(Read::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Defaults::class)]
#[UsesClass(Identity::class)]
#[CoversClass(ElementFacts::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(SocialImage::class)]
#[UsesClass(Consent::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(Presence::class)]
#[Group('unit')]
final class ElementResolverTest extends TestCase
{
    private static function resolver(): ElementResolver
    {
        return new ElementResolver(new PlaceholderPatterns(), new UrlSocialImages([404]));
    }

    private static function site(): SiteValues
    {
        return new SiteValues('IF Architecture', new Defaults('Architecture and interiors.', 1));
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
    public function describesTheMainEntityWhenTheProfileNamesASchemaType(): void
    {
        $profile = new Profile(
            'p',
            new ProfileKey(ProfileTarget::EntryType, 't'),
            new Chains(
                new Chain(['title']),
                new Chain(['summary']),
            ),
            new SchemaMapping('Product', ['sku' => new Chain(['sku'])]),
        );
        $fields = new ArrayFields(['title' => 'Oak chair', 'summary' => 'A chair.', 'sku' => 'C-1']);
        $input  = new ElementInput(
            self::site(),
            new ElementSource(null, $fields),
            $profile,
            new OverrideValues(
                new Texts('Buy the oak chair'),
            ),
        );

        $untitled = new ElementInput(self::site(), new ElementSource(null, new ArrayFields()), $profile);

        static::assertEquals(
            [new Entity('Product', 'Oak chair', 'A chair.', ['sku' => 'C-1']), 'IF Architecture', null, null],
            [
                self::resolver()->resolve($input)->facts->entity,
                self::resolver()->resolve($untitled)->facts->entity?->name,
                self::resolver()->resolve(new ElementInput(self::site()))->facts->entity,
                self::resolver()
                    ->resolve(new ElementInput(self::site(), profile: ProfileFactory::make()))
                    ->facts
                    ->entity,
            ],
        );
    }

    #[Test]
    public function dropsAnImageThatCannotBeShown(): void
    {
        $resolved = self::resolver()->resolve(new ElementInput(new SiteValues(defaults: new Defaults(imageId: 404))));

        static::assertNull($resolved->image);
    }

    #[Test]
    public function fallsBackToTheUnpatternedTextWhenAPatternGivesNothing(): void
    {
        $site     = new SiteValues('IF', new Defaults('Site description'), new Patterns(' ', ''));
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
    public function goesOnToTheNextImageWhenOneCannotBeShared(): void
    {
        $profile = ProfileFactory::chains(['title'], image: ['logo', 'default']);
        $fields  = new ArrayFields(assets: ['logo' => 404]);
        $site    = new SiteValues('IF', new Defaults(imageId: 1));

        $fromChain    = self::resolver()->resolve(new ElementInput($site, new ElementSource(null, $fields), $profile));
        $fromOverride = self::resolver()
            ->resolve(new ElementInput(
                $site,
                new ElementSource(null, $fields),
                $profile,
                new OverrideValues(imageId: 404),
            ));

        static::assertSame(
            ['https://example.test/1.jpg', 'https://example.test/1.jpg'],
            [$fromChain->image?->url, $fromOverride->image?->url],
        );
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

        static::assertSame([$overrides, $links], [$resolved->overrides, $resolved->facts->links]);
    }

    #[Test]
    public function keepsTheTitleBeforeThePatternForSharing(): void
    {
        $profile = ProfileFactory::chains(['seoTitle', 'title'], ['summary']);
        $fields  = new ArrayFields(['title' => 'Church House']);
        $site    = new SiteValues('IF', patterns: new Patterns('{title} – {siteName}', '{description}'));

        $resolved = self::resolver()->resolve(new ElementInput($site, new ElementSource(null, $fields), $profile));

        static::assertSame('Church House', $resolved->facts->plainTitle);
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
    public function usesTheSiteNameAloneForPagesWithoutATitle(): void
    {
        static::assertSame('IF Architecture', self::resolver()->resolve(new ElementInput(self::site()))->title);
    }
}
