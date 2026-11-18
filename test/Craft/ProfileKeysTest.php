<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use craft\elements\Asset;
use craft\elements\Category;
use craft\elements\Entry;
use craft\models\CategoryGroup;
use craft\models\EntryType;
use craft\models\Section;
use parallelogram\seo\craft\ProfileKeys;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\test\TestAsset\Fake\ProductElement;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use yii\base\InvalidConfigException;

/**
 * @internal
 */
#[CoversClass(ProfileKeys::class)]
#[Group('integration')]
#[Group('craft')]
final class ProfileKeysTest extends TestCase
{
    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function givesACategoryItsGroup(): void
    {
        $category = $this->createStub(Category::class);
        $category->method('getGroup')->willReturn(new CategoryGroup(['uid' => 'group-uid']));

        static::assertEquals([new ProfileKey(ProfileTarget::CategoryGroup, 'group-uid')], ProfileKeys::for($category));
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function givesAnEntryItsSectionThenType(): void
    {
        $entry = $this->createStub(Entry::class);
        $entry->method('getSection')->willReturn(new Section(['uid' => 'section-uid']));
        $entry->method('getType')->willReturn(new EntryType(['uid' => 'type-uid']));

        static::assertEquals(
            [
                new ProfileKey(ProfileTarget::Section, 'section-uid'),
                new ProfileKey(ProfileTarget::EntryType, 'type-uid'),
            ],
            ProfileKeys::for($entry),
        );
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function givesANestedEntryOnlyItsType(): void
    {
        $entry = $this->createStub(Entry::class);
        $entry->method('getSection')->willReturn(null);
        $entry->method('getType')->willReturn(new EntryType(['uid' => 'type-uid']));

        static::assertEquals([new ProfileKey(ProfileTarget::EntryType, 'type-uid')], ProfileKeys::for($entry));
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function givesAProductItsType(): void
    {
        $type          = new stdClass();
        $type->uid     = 'product-type-uid';
        $product       = new ProductElement();
        $product->type = $type;

        static::assertEquals(
            [new ProfileKey(ProfileTarget::ProductType, 'product-type-uid')],
            ProfileKeys::for($product),
        );
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function givesOtherElementsNothing(): void
    {
        static::assertSame([[], []], [ProfileKeys::for(new Asset()), ProfileKeys::for(new ProductElement())]);
    }
}
