<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\models\CategoryGroup;
use craft\models\EntryType;
use craft\models\Section;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;

use function array_map;
use function explode;
use function in_array;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * What profiles can be attached to, for the profile form, and the names of
 * the things existing profiles are attached to.
 *
 * Commerce product types are offered when Commerce is installed; they're
 * passed in as plain name and UID pairs, so this needn't depend on Commerce.
 *
 * @internal
 */
final readonly class ProfileTargets
{
    /**
     * @param list<Section> $sections
     * @param list<EntryType> $entryTypes
     * @param list<CategoryGroup> $categoryGroups
     * @param list<array{name: string, uid: string}> $productTypes
     */
    public function __construct(
        private array $sections,
        private array $entryTypes,
        private array $categoryGroups,
        private array $productTypes = [],
    ) {}

    /**
     * A form value back into a key, or null when it isn't one.
     */
    public static function key(string $value): ?ProfileKey
    {
        $parts  = explode(':', $value, limit: 2);
        $target = ProfileTarget::tryFrom($parts[0]);
        $uid    = $parts[1] ?? '';

        return null === $target || '' === $uid ? null : new ProfileKey($target, $uid);
    }

    public static function value(ProfileKey $key): string
    {
        return "{$key->target->value}:{$key->uid}";
    }

    /**
     * @return array{label: string, value: string}
     */
    private static function option(ProfileTarget $target, ?string $name, ?string $uid): array
    {
        return [
            'label' => "{$target->label()}: {$name}",
            'value' => self::value(new ProfileKey($target, (string) $uid)),
        ];
    }

    /**
     * The targets that have no profile yet, for the New profile modal,
     * grouped by kind ("Sections", "Entry types"…) and named plainly.
     *
     * @param list<ProfileKey> $taken
     *
     * @return list<array{label: string, value: string, group: string}>
     */
    public function available(array $taken): array
    {
        $used = array_map(self::value(...), $taken);
        $free = [];

        foreach ($this->options() as $option) {
            if (in_array($option['value'], $used, strict: true)) {
                continue;
            }

            $key    = self::key($option['value']);
            $free[] = [
                'label' => null === $key ? $option['label'] : $this->plainName($key),
                'value' => $option['value'],
                'group' => null === $key ? '' : self::plural($key->target),
            ];
        }

        return $free;
    }

    /**
     * The name of what a key points at without its kind, e.g. "Practice
     * Page"; its UID when that no longer exists.
     */
    public function plainName(ProfileKey $key): string
    {
        $prefix = "{$key->target->label()}: ";
        $name   = $this->name($key);

        return str_starts_with($name, $prefix) ? substr($name, strlen($prefix)) : $key->uid;
    }

    private static function plural(ProfileTarget $target): string
    {
        return match ($target) {
            ProfileTarget::CategoryGroup => 'Category groups',
            ProfileTarget::EntryType     => 'Entry types',
            ProfileTarget::ProductType   => 'Product types',
            ProfileTarget::Section       => 'Sections',
        };
    }

    /**
     * The name of what a key points at, or its UID when that no longer exists.
     */
    public function name(ProfileKey $key): string
    {
        foreach ($this->options() as $option) {
            if (self::value($key) === $option['value']) {
                return $option['label'];
            }
        }

        return "{$key->target->label()} {$key->uid}";
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public function options(): array
    {
        $options = [];

        foreach ($this->sections as $section) {
            $options[] = self::option(ProfileTarget::Section, $section->name, $section->uid);
        }

        foreach ($this->entryTypes as $type) {
            $options[] = self::option(ProfileTarget::EntryType, $type->name, $type->uid);
        }

        foreach ($this->categoryGroups as $group) {
            $options[] = self::option(ProfileTarget::CategoryGroup, $group->name, $group->uid);
        }

        foreach ($this->productTypes as $type) {
            $options[] = self::option(ProfileTarget::ProductType, $type['name'], $type['uid']);
        }

        return $options;
    }
}
