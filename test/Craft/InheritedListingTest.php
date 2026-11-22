<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use Override;
use parallelogram\seo\craft\InheritedListing;
use parallelogram\seo\profiles\InheritedInclude;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(InheritedListing::class)]
#[UsesClass(InheritedInclude::class)]
#[UsesClass(Listing::class)]
#[UsesClass(Profile::class)]
#[UsesClass(ProfileKey::class)]
#[UsesClass(ProfileSet::class)]
#[UsesClass(SitemapRules::class)]
#[Group('integration')]
#[Group('craft')]
final class InheritedListingTest extends TestCase
{
    use UsesCraftAppTrait;

    private static function pagesEntryType(): ProfileKey
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages');

        return new ProfileKey(ProfileTarget::EntryType, (string) ($section?->getEntryTypes()[0] ?? null)?->uid);
    }

    private static function pagesSection(): ProfileKey
    {
        return new ProfileKey(
            ProfileTarget::Section,
            (string) Craft::$app->getEntries()->getSectionByHandle('pages')?->uid,
        );
    }

    #[Test]
    public function inheritsFromTheSectionsEntryTypeProfiles(): void
    {
        $profiles = new ProfileSet([
            ProfileFactory::listing(self::pagesEntryType(), new Listing('', new SitemapRules(false))),
        ]);

        static::assertSame(InheritedInclude::No, InheritedListing::include(self::pagesSection(), $profiles));
    }

    #[Test]
    public function inheritsTheDefaultForAnUnknownSection(): void
    {
        static::assertSame(
            InheritedInclude::Yes,
            InheritedListing::include(new ProfileKey(ProfileTarget::Section, 'missing'), new ProfileSet([])),
        );
    }

    #[Test]
    public function inheritsTheDefaultOutsideSections(): void
    {
        static::assertSame(
            InheritedInclude::Yes,
            InheritedListing::include(self::pagesEntryType(), new ProfileSet([])),
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
