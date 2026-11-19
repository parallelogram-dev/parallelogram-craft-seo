<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

/**
 * Robots meta values. Outside the live environment every page is
 * {@see NOT_LIVE}, whatever an editor chose.
 *
 * @api
 */
final class Robots
{
    public const string NOT_LIVE = 'noindex, nofollow';

    /**
     * For error pages, such as a 404: not indexed, but their links followed.
     */
    public const string ERROR = 'noindex';

    public static function live(Indexing $indexing): string
    {
        return ($indexing->noindex ? 'noindex' : 'index') . ', ' . ($indexing->nofollow ? 'nofollow' : 'follow');
    }
}
