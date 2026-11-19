<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\ChangeFrequency;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;

/**
 * @internal
 */
#[CoversClass(ProfileSet::class)]
#[UsesClass(Profile::class)]
#[UsesClass(ProfileKey::class)]
#[UsesClass(Chains::class)]
#[UsesClass(Chain::class)]
#[UsesClass(SchemaMapping::class)]
#[UsesClass(Listing::class)]
#[UsesClass(SitemapRules::class)]
#[UsesClass(ChangeFrequency::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class ProfileSetTest extends TestCase
{
    private static function section(): ProfileKey
    {
        return new ProfileKey(ProfileTarget::Section, 's');
    }

    private static function type(): ProfileKey
    {
        return new ProfileKey(ProfileTarget::EntryType, 't');
    }

    #[Test]
    public function countsTheFirstOfTwoProfilesForTheSameKey(): void
    {
        $first = ProfileFactory::make(
            uid: 'first',
            key: self::type(),
        );
        $second = ProfileFactory::make(
            uid: 'second',
            key: self::type(),
        );

        static::assertSame([$first], (new ProfileSet([$first, $second]))->matching([self::type()]));
    }

    #[Test]
    public function findsAProfileByUid(): void
    {
        $profile = ProfileFactory::make(uid: 'b');
        $set     = new ProfileSet([ProfileFactory::make(uid: 'a'), $profile]);

        static::assertSame([$profile, null], [$set->byUid('b'), $set->byUid('missing')]);
    }

    #[Test]
    public function prefersTheFirstKeyThatHasAProfile(): void
    {
        $section = ProfileFactory::make(
            uid: 'section',
            key: new ProfileKey(ProfileTarget::Section, 's'),
        );
        $type = ProfileFactory::make(
            uid: 'type',
            key: new ProfileKey(ProfileTarget::EntryType, 't'),
        );
        $set = new ProfileSet([$type, $section]);

        static::assertSame(
            [$section, $type, null],
            [
                $set->first([
                    new ProfileKey(ProfileTarget::Section, 's'),
                    new ProfileKey(ProfileTarget::EntryType, 't'),
                ]),
                $set->first([
                    new ProfileKey(ProfileTarget::Section, 'other'),
                    new ProfileKey(ProfileTarget::EntryType, 't'),
                ]),
                $set->first([new ProfileKey(ProfileTarget::EntryType, 's')]),
            ],
        );
    }

    #[Test]
    public function readsNothingFromMissingConfig(): void
    {
        static::assertSame([], ProfileSet::fromConfig(null)->profiles);
    }

    #[Test]
    public function readsProjectConfigSkippingBrokenEntries(): void
    {
        $set = ProfileSet::fromConfig([
            'good'   => ['target' => 'entryType', 'targetUid' => 't'],
            'broken' => ['target' => 'entryType'],
            7        => ['target' => 'entryType', 'targetUid' => 'numeric key'],
            'scalar' => 'not an entry',
        ]);

        static::assertSame(['good'], array_map(static fn(Profile $profile): string => $profile->uid, $set->profiles));
    }

    #[Test]
    public function takesEachSitemapRuleFromTheMostSpecificProfileThatSetsIt(): void
    {
        $set = new ProfileSet([
            ProfileFactory::listing(
                self::type(),
                new Listing(sitemap: new SitemapRules(
                    false,
                    0.3,
                    ChangeFrequency::Daily,
                )),
                uid: 'type',
            ),
            ProfileFactory::listing(
                self::section(),
                new Listing(sitemap: new SitemapRules(
                    priority: 0.9,
                )),
                uid: 'section',
            ),
        ]);

        static::assertEquals(
            [new SitemapRules(false, 0.9, ChangeFrequency::Daily), new SitemapRules()],
            [$set->sitemapRules([self::section(), self::type()]), $set->sitemapRules([])],
        );
    }

    #[Test]
    public function takesTheIndexPageFromTheMostSpecificProfileThatNamesOne(): void
    {
        $set = new ProfileSet([
            ProfileFactory::listing(self::section(), new Listing(), uid: 'section'),
            ProfileFactory::listing(self::type(), new Listing('projects'), uid: 'type'),
        ]);

        static::assertSame(
            ['projects', '', ''],
            [
                $set->indexPage([self::section(), self::type()]),
                $set->indexPage([self::section()]),
                $set->indexPage([]),
            ],
        );
    }
}
