<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\elements\Category;
use craft\elements\Entry;
use craft\helpers\ArrayHelper;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\support\Read;
use yii\base\InvalidConfigException;

/**
 * The profile keys that apply to an element, most specific first: an entry's
 * section, then its entry type; a category's group; a Commerce product's
 * type.
 *
 * @internal
 */
final class ProfileKeys
{
    /**
     * @return list<ProfileKey>
     *
     * @throws InvalidConfigException When a category's group or an entry's type is missing.
     */
    public static function for(ElementInterface $element): array
    {
        return match (true) {
            $element instanceof Entry           => self::keys([
                [ProfileTarget::Section, Read::string($element->getSection()?->uid)],
                [ProfileTarget::EntryType, Read::string($element->getType()->uid)],
            ]),
            $element instanceof Category        => self::keys([[
                ProfileTarget::CategoryGroup,
                Read::string($element->getGroup()->uid),
            ]]),
            'product' === $element::refHandle() => self::keys([
                [ProfileTarget::ProductType, Read::string(ArrayHelper::getValue($element, key: 'type.uid'))],
            ]),
            default                             => [],
        };
    }

    /**
     * @param list<array{ProfileTarget, string}> $candidates
     *
     * @return list<ProfileKey>
     */
    private static function keys(array $candidates): array
    {
        $keys = [];

        foreach ($candidates as [$target, $uid]) {
            if ('' === $uid) {
                continue;
            }

            $keys[] = new ProfileKey($target, $uid);
        }

        return $keys;
    }
}
