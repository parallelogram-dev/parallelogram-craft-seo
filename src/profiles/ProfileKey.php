<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\craftkit\cache\Tag;

/**
 * One thing a profile can be attached to: a section, entry type, category
 * group or product type, identified by its UID.
 *
 * @api
 */
final readonly class ProfileKey
{
    public function __construct(
        public ProfileTarget $target,
        public string $uid,
    ) {}

    /**
     * The cache tag carried by everything resolved through this key, whether
     * or not a profile exists for it yet, so adding, changing or removing the
     * profile purges exactly those pages.
     */
    public function tag(): string
    {
        return Tag::custom('seo-profile', $this->target->value, $this->uid);
    }
}
