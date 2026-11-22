<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\elements\Category;
use craft\elements\Entry;
use craft\models\FieldLayout;
use Override;
use parallelogram\seo\craft\AvailableTargets;
use parallelogram\seo\craft\CommerceProductTypes;
use parallelogram\seo\craft\ProfileForms;
use parallelogram\seo\craft\ProfileTargets;
use parallelogram\seo\craft\TargetFields;
use parallelogram\seo\profiles\FieldKinds;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

use function array_column;

/**
 * What the profile editor learns about a target from Craft: its kind, how to
 * find a sample element, its fields, and Commerce's product types.
 *
 * @internal
 */
#[CoversClass(TargetFields::class)]
#[CoversClass(CommerceProductTypes::class)]
#[CoversClass(AvailableTargets::class)]
#[CoversClass(ProfileForms::class)]
#[CoversClass(ProfileTargets::class)]
#[Group('integration')]
#[Group('craft')]
final class TargetFieldsTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string PRODUCT_TYPE = 'a0c1d2e3-0000-4000-8000-000000000020';

    private const string MISSING = 'a0c1d2e3-0000-4000-8000-000000000021';

    /**
     * @return array<string, array{mixed}>
     */
    public static function provideNotCommerce(): array
    {
        return [
            'no plugin'                  => [null],
            'a plugin without types'     => [new stdClass()],
            'a service without a lookup' => [
                new class {
                    public function getProductTypes(): object
                    {
                        return new stdClass();
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function providePlainNames(): array
    {
        return [
            'a product type'   => [self::PRODUCT_TYPE, 'Shirts'],
            'one that is gone' => [self::MISSING, self::MISSING],
        ];
    }

    private static function pages(): ProfileKey
    {
        return new ProfileKey(
            ProfileTarget::Section,
            (string) Craft::$app->getEntries()->getSectionByHandle('pages')?->uid,
        );
    }

    private static function productType(): object
    {
        return new class(self::PRODUCT_TYPE) {
            public int $id = 7;

            public string $name = 'Shirts';

            public function __construct(
                public string $uid,
            ) {}

            public function getFieldLayout(): FieldLayout
            {
                return new FieldLayout();
            }
        };
    }

    #[Test]
    public function describesACategoryGroupThatIsGoneWithNoGroup(): void
    {
        static::assertSame(
            [
                'type'        => 'Category group',
                'single'      => false,
                'elementType' => Category::class,
                'criteria'    => ['groupId' => 0],
            ],
            (new TargetFields())->describe(new ProfileKey(ProfileTarget::CategoryGroup, self::MISSING)),
        );
    }

    #[Test]
    public function describesAnEntryTypeByItsEntries(): void
    {
        $type = Craft::$app->getEntries()->getEntryTypeByHandle('page');

        static::assertSame(
            ['typeId' => (int) $type?->id],
            (new TargetFields())->describe(new ProfileKey(ProfileTarget::EntryType, (string) $type?->uid))['criteria'],
        );
    }

    #[Test]
    public function describesAProductTypeByItsId(): void
    {
        static::assertSame(
            ['typeId' => 7],
            (new TargetFields([self::productType()]))->describe(
                new ProfileKey(ProfileTarget::ProductType, self::PRODUCT_TYPE),
            )['criteria'],
        );
    }

    #[Test]
    public function describesAProductTypeThatIsGoneWithNoType(): void
    {
        static::assertSame(
            ['typeId' => 0],
            (new TargetFields([self::productType()]))->describe(
                new ProfileKey(ProfileTarget::ProductType, self::MISSING),
            )['criteria'],
        );
    }

    #[Test]
    public function describesASectionByItsEntries(): void
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages');

        static::assertSame(
            [
                'type'        => 'Section',
                'single'      => false,
                'elementType' => Entry::class,
                'criteria'    => ['sectionId' => (int) $section?->id],
            ],
            (new TargetFields())->describe(self::pages()),
        );
    }

    #[Test]
    #[DataProvider('provideNotCommerce')]
    public function findsNoProductTypesInSomethingThatIsNotCommerce(mixed $plugin): void
    {
        static::assertSame([], CommerceProductTypes::fromPlugin($plugin));
    }

    #[Test]
    public function findsNoProductTypesWithoutCommerce(): void
    {
        static::assertSame([], CommerceProductTypes::installed());
    }

    #[Test]
    public function findsTheProductTypesCommerceOffers(): void
    {
        $type   = self::productType();
        $plugin = new readonly class($type) {
            public function __construct(
                private object $type,
            ) {}

            public function getProductTypes(): object
            {
                return new readonly class($this->type) {
                    public function __construct(
                        private object $type,
                    ) {}

                    /**
                     * @return list<mixed>
                     */
                    public function getAllProductTypes(): array
                    {
                        return [$this->type, 'not a type'];
                    }
                };
            }
        };

        static::assertSame([$type], CommerceProductTypes::fromPlugin($plugin));
    }

    #[Test]
    public function listsAnEntryTypesFields(): void
    {
        $type = Craft::$app->getEntries()->getEntryTypeByHandle('page');

        static::assertSame(
            ['title', 'gallery'],
            array_column(
                (new TargetFields())->fields(new ProfileKey(ProfileTarget::EntryType, (string) $type?->uid)),
                'handle',
            ),
        );
    }

    #[Test]
    public function listsAProductTypesFields(): void
    {
        static::assertSame(
            ['title'],
            array_column(
                (new TargetFields([self::productType()]))->fields(
                    new ProfileKey(ProfileTarget::ProductType, self::PRODUCT_TYPE),
                ),
                'handle',
            ),
        );
    }

    #[Test]
    public function listsASectionsFieldsAfterTheTitleWithTheirKinds(): void
    {
        static::assertSame(
            [
                ['handle' => 'title', 'name' => 'Title', 'kind' => FieldKinds::TEXT],
                ['handle' => 'gallery', 'name' => 'Gallery', 'kind' => FieldKinds::ASSET],
            ],
            (new TargetFields())->fields(self::pages()),
        );
    }

    #[Test]
    public function listsOnlyTheTitleForATargetWithoutALayout(): void
    {
        static::assertSame(
            ['title'],
            array_column(
                (new TargetFields())->fields(new ProfileKey(ProfileTarget::CategoryGroup, self::MISSING)),
                'handle',
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function namesAnIndexPageChosenByUid(): void
    {
        $page = $this->makePage();

        static::assertSame(
            ['uid' => (string) $page->uid, 'id' => (int) $page->id, 'title' => (string) $page, 'type' => Entry::class],
            ProfileForms::indexElement((string) $page->uid),
        );
    }

    #[Test]
    #[DataProvider('providePlainNames')]
    public function namesATargetWithoutItsKind(string $uid, string $name): void
    {
        $targets = new ProfileTargets([], [], [], [['name' => 'Shirts', 'uid' => self::PRODUCT_TYPE]]);

        static::assertSame($name, $targets->plainName(new ProfileKey(ProfileTarget::ProductType, $uid)));
    }

    #[Test]
    public function namesNoIndexPageForAnAddress(): void
    {
        static::assertNull(ProfileForms::indexElement('shop'));
    }

    #[Test]
    public function namesProductTypesForTheTargetList(): void
    {
        static::assertSame(
            [['name' => 'Shirts', 'uid' => self::PRODUCT_TYPE]],
            (new TargetFields([self::productType()]))->productTypes(),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function offersAPageTheProfileAppliesToAsTheSample(): void
    {
        $page = $this->makePage();

        static::assertSame(
            ['id' => (int) $page->id, 'title' => (string) $page],
            ProfileForms::sampleElement(Entry::class, ['id' => (int) $page->id]),
        );
    }

    #[Test]
    public function offersATargetThatCannotBeReadUnderItsOwnLabel(): void
    {
        $targets = new ProfileTargets([], [], [], [['name' => 'Shirts', 'uid' => '']]);

        static::assertSame(
            [['label' => 'Product type: Shirts', 'value' => 'productType:', 'group' => '']],
            AvailableTargets::of($targets, []),
        );
    }

    #[Test]
    public function offersNoSampleForAnElementTypeThatIsNotInstalled(): void
    {
        static::assertNull(ProfileForms::sampleElement('craft\\commerce\\elements\\Product', ['typeId' => 7]));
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
