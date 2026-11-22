<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use parallelogram\seo\profiles\InheritedInclude;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\profiles\ProfileTarget;

/**
 * What a profile inherits for Include in sitemap: a section inherits from
 * the profiles of its entry types; anything else from the default (yes).
 *
 * @internal
 */
final class InheritedListing
{
    public static function include(ProfileKey $key, ProfileSet $profiles): InheritedInclude
    {
        if (ProfileTarget::Section !== $key->target) {
            return InheritedInclude::Yes;
        }

        $section = Craft::$app->getEntries()->getSectionByUid($key->uid);
        $rules   = [];

        foreach ($section?->getEntryTypes() ?? [] as $entryType) {
            $profile = $profiles->first([new ProfileKey(ProfileTarget::EntryType, (string) $entryType->uid)]);
            $rules[] = $profile?->listing->sitemap->include;
        }

        return InheritedInclude::resolve($rules);
    }
}
