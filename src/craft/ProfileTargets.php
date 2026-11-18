<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\models\CategoryGroup;
use craft\models\EntryType;
use craft\models\Section;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;

use function explode;

/**
 * What profiles can be attached to, for the profile form, and the names of
 * the things existing profiles are attached to.
 *
 * Commerce product types aren't offered in the form yet; their profiles can
 * be added to project config by hand.
 *
 * @internal
 */
final readonly class ProfileTargets
{
    /**
     * @param list<Section> $sections
     * @param list<EntryType> $entryTypes
     * @param list<CategoryGroup> $categoryGroups
     */
    public function __construct(
        private array $sections,
        private array $entryTypes,
        private array $categoryGroups,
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

        return $options;
    }
}
