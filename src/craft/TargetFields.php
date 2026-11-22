<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\base\FieldInterface;
use craft\elements\Category;
use craft\elements\Entry;
use craft\models\FieldLayout;
use craft\models\Section;
use parallelogram\seo\profiles\FieldKinds;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\support\Read;

use function array_filter;
use function array_map;
use function array_values;
use function is_object;
use function method_exists;

/**
 * What a profile's target is, for the profile editor: its kind, whether it's
 * a single, how to choose one of its elements as the live sample, and the
 * fields its layouts have, each with the kind of value it holds.
 *
 * Commerce product types are passed in ({@see CommerceProductTypes}), so this
 * needn't depend on Commerce.
 *
 * @internal
 */
final readonly class TargetFields
{
    /**
     * @param list<object> $productTypes
     */
    public function __construct(
        private array $productTypes = [],
    ) {}

    /**
     * @return array{handle: string, name: string, kind: string}
     */
    private static function field(FieldInterface $field): array
    {
        return [
            'handle' => (string) $field->handle,
            'name'   => (string) $field->name,
            'kind'   => FieldKinds::of($field::class),
        ];
    }

    private static function layout(mixed $layout): ?FieldLayout
    {
        return $layout instanceof FieldLayout ? $layout : null;
    }

    private static function layoutOf(mixed $owner): ?FieldLayout
    {
        return is_object($owner) && method_exists($owner, 'getFieldLayout')
            ? self::layout($owner->getFieldLayout())
            : null;
    }

    /**
     * @return array{type: string, single: bool, elementType: string, criteria: array<string, int>}
     */
    public function describe(ProfileKey $key): array
    {
        $entries = Craft::$app->getEntries();
        $section = ProfileTarget::Section === $key->target ? $entries->getSectionByUid($key->uid) : null;

        return match ($key->target) {
            ProfileTarget::Section       => [
                'type'        => 'Section',
                'single'      => Section::TYPE_SINGLE === $section?->type,
                'elementType' => Entry::class,
                'criteria'    => ['sectionId' => (int) $section?->id],
            ],
            ProfileTarget::EntryType     => [
                'type'        => 'Entry type',
                'single'      => false,
                'elementType' => Entry::class,
                'criteria'    => ['typeId' => (int) $entries->getEntryTypeByUid($key->uid)?->id],
            ],
            ProfileTarget::CategoryGroup => [
                'type'        => 'Category group',
                'single'      => false,
                'elementType' => Category::class,
                'criteria'    => ['groupId' => (int) Craft::$app->getCategories()->getGroupByUid($key->uid)?->id],
            ],
            ProfileTarget::ProductType   => [
                'type'        => 'Product type',
                'single'      => false,
                'elementType' => 'craft\\commerce\\elements\\Product',
                'criteria'    => ['typeId' => Read::int($this->productType($key->uid)->id ?? null) ?? 0],
            ],
        };
    }

    /**
     * The fields on the target's layouts (every entry type of a section),
     * plus the element's own title, once each.
     *
     * @return list<array{handle: string, name: string, kind: string}>
     */
    public function fields(ProfileKey $key): array
    {
        $fields = ['title' => ['handle' => 'title', 'name' => 'Title', 'kind' => FieldKinds::TEXT]];

        foreach ($this->layouts($key) as $layout) {
            foreach ($layout->getCustomFields() as $field) {
                $fields[(string) $field->handle] ??= self::field($field);
            }
        }

        return array_values($fields);
    }

    /**
     * The product types as plain name and UID pairs, for the target list.
     *
     * @return list<array{name: string, uid: string}>
     */
    public function productTypes(): array
    {
        $types = [];

        foreach ($this->productTypes as $type) {
            $types[] = ['name' => Read::string($type->name ?? null), 'uid' => Read::string($type->uid ?? null)];
        }

        return $types;
    }

    /**
     * @return list<FieldLayout>
     */
    private function layouts(ProfileKey $key): array
    {
        $entries = Craft::$app->getEntries();

        $owners = match ($key->target) {
            ProfileTarget::Section       => $entries->getSectionByUid($key->uid)?->getEntryTypes() ?? [],
            ProfileTarget::EntryType     => [$entries->getEntryTypeByUid($key->uid)],
            ProfileTarget::CategoryGroup => [Craft::$app->getCategories()->getGroupByUid($key->uid)],
            ProfileTarget::ProductType   => [$this->productType($key->uid)],
        };

        return array_values(array_filter(array_map(self::layoutOf(...), $owners)));
    }

    private function productType(string $uid): ?object
    {
        foreach ($this->productTypes as $type) {
            if ($uid === ($type->uid ?? null)) {
                return $type;
            }
        }

        return null;
    }
}
