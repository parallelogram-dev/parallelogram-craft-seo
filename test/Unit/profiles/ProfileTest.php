<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\ChangeFrequency;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Profile::class)]
#[CoversClass(ProfileKey::class)]
#[CoversClass(ProfileTarget::class)]
#[CoversClass(Chains::class)]
#[UsesClass(Chain::class)]
#[UsesClass(SchemaMapping::class)]
#[UsesClass(Listing::class)]
#[UsesClass(SitemapRules::class)]
#[UsesClass(ChangeFrequency::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class ProfileTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideIncompleteConfig(): array
    {
        return [
            'no target'        => [['targetUid' => 'abc']],
            'unknown target'   => [['target' => 'globalSet', 'targetUid' => 'abc']],
            'no target UID'    => [['target' => 'section']],
            'empty target UID' => [['target' => 'section', 'targetUid' => '']],
        ];
    }

    /**
     * @return array<string, array{ProfileTarget, string}>
     */
    public static function provideTargets(): array
    {
        return [
            'category group' => [ProfileTarget::CategoryGroup, 'Category group'],
            'entry type'     => [ProfileTarget::EntryType, 'Entry type'],
            'product type'   => [ProfileTarget::ProductType, 'Product type'],
            'section'        => [ProfileTarget::Section, 'Section'],
        ];
    }

    #[Test]
    public function defaultsToTheElementTitleAndSiteDefaults(): void
    {
        $chains = new Chains();

        static::assertSame(
            [['title'], ['default'], ['default']],
            [$chains->title->steps, $chains->description->steps, $chains->image->steps],
        );
    }

    #[Test]
    #[DataProvider('provideTargets')]
    public function namesItsTarget(ProfileTarget $target, string $label): void
    {
        static::assertSame($label, $target->label());
    }

    /**
     * @param array<string, mixed> $config
     */
    #[Test]
    #[DataProvider('provideIncompleteConfig')]
    public function needsToKnowWhatItAppliesTo(array $config): void
    {
        static::assertNull(Profile::fromConfig('uid', $config));
    }

    #[Test]
    public function roundTripsThroughProjectConfig(): void
    {
        $config = [
            'target'           => 'section',
            'targetUid'        => 'section-uid',
            'title'            => ['seoTitle', 'title'],
            'description'      => ['summary', 'default'],
            'image'            => ['hero', 'gallery[0]', 'default'],
            'schemaType'       => 'Article',
            'schemaProperties' => ['author.name' => ['authorName', '"IF Architecture"']],
            'indexPage'        => 'projects',
            'sitemap'          => ['include' => true, 'priority' => 0.8, 'changefreq' => 'weekly'],
        ];

        static::assertSame($config, Profile::fromConfig('uid', $config)?->toConfig());
    }

    #[Test]
    public function tagsWhatItAppliesTo(): void
    {
        static::assertSame('p::seo-profile:section:abc', (new ProfileKey(ProfileTarget::Section, 'abc'))->tag());
    }

    #[Test]
    public function treatsAnEmptySchemaTypeAsNone(): void
    {
        static::assertNull(Profile::fromConfig('uid', [
            'target'     => 'section',
            'targetUid'  => 'abc',
            'schemaType' => '',
        ])?->schema);
    }
}
