<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\schema;

use parallelogram\seo\schema\SchemaTypeOptions;
use parallelogram\seo\schema\SchemaVocabulary;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_map;
use function dirname;

/**
 * @internal
 */
#[CoversClass(SchemaVocabulary::class)]
#[CoversClass(SchemaTypeOptions::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class SchemaVocabularyTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideFamilies(): array
    {
        return [
            'a page type'              => ['AboutPage', 'Web pages'],
            'a local business subtype' => ['Architect', 'Local businesses'],
            'an organisation'          => ['Organization', 'Organisations'],
            'a place'                  => ['Place', 'Places'],
            'a type in no family'      => ['Widget', 'Other'],
        ];
    }

    private static function vocabulary(): SchemaVocabulary
    {
        return SchemaVocabulary::fromFile(dirname(__DIR__, levels: 2) . '/TestAsset/Fixture/schemaorg-mini.json');
    }

    #[Test]
    public function isEmptyWithoutAFile(): void
    {
        $vocabulary = SchemaVocabulary::fromFile(__DIR__ . '/missing.json');

        static::assertSame(['', []], [$vocabulary->version, $vocabulary->types]);
    }

    #[Test]
    public function listsATypeAndEveryTypeItDescendsFromNearestFirst(): void
    {
        static::assertSame(
            ['Architect', 'ProfessionalService', 'LocalBusiness', 'Organization', 'Place', 'Thing'],
            self::vocabulary()->ancestors('Architect'),
        );
    }

    #[Test]
    public function listsTypesAsPickerOptionsByFamilyThenLabel(): void
    {
        $options = SchemaTypeOptions::of(self::vocabulary());

        static::assertSame(
            [
                ['AboutPage',           'Web pages'],
                ['WebPage',             'Web pages'],
                ['Architect',           'Local businesses'],
                ['LocalBusiness',       'Local businesses'],
                ['ProfessionalService', 'Local businesses'],
                ['Organization',        'Organisations'],
                ['CreativeWork',        'Creative works'],
                ['Place',               'Places'],
                ['Thing',               'Other'],
                ['Widget',              'Other'],
            ],
            array_map(
                /**
                 * @param array{label: string, value: string, group: string, description: string} $option
                 *
                 * @return list{string, string}
                 */
                static fn(array $option): array => [$option['value'], $option['group']],
                $options,
            ),
        );
    }

    #[Test]
    #[DataProvider('provideFamilies')]
    public function putsEachTypeInItsFamily(string $type, string $family): void
    {
        static::assertSame($family, self::vocabulary()->family($type));
    }

    #[Test]
    public function readsTheVersionAndDescriptions(): void
    {
        $vocabulary = self::vocabulary();

        static::assertSame(
            ['30.1', 'An architect.'],
            [
                $vocabulary->version,
                array_column(SchemaTypeOptions::of($vocabulary), 'description', 'value')['Architect'] ?? null,
            ],
        );
    }
}
