<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use function array_unique;
use function count;

/**
 * What "inherit" means for a profile's Include in sitemap setting: pages are
 * included unless a less specific rule leaves them out, so with no rules it's
 * yes; when the rules it inherits from disagree, it varies.
 *
 * @api
 */
enum InheritedInclude: string
{
    case Yes    = 'yes';
    case No     = 'no';
    case Varies = 'varies';

    /**
     * @param list<bool|null> $rules The include rules inherited from (null where a profile sets none).
     */
    public static function resolve(array $rules): self
    {
        $resolved = [];

        foreach ($rules as $rule) {
            $resolved[] = false !== $rule;
        }

        $distinct = array_unique($resolved);

        if (count($distinct) > 1) {
            return self::Varies;
        }

        return $distinct[0] ?? true ? self::Yes : self::No;
    }

    /**
     * The select option's label, e.g. "Yes (Inherited)".
     */
    public function label(): string
    {
        return match ($this) {
            self::Yes    => 'Yes (Inherited)',
            self::No     => 'No (Inherited)',
            self::Varies => 'Varies by entry type (Inherited)',
        };
    }
}
