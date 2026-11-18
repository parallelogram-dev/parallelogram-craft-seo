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

    public static function live(Indexing $indexing): string
    {
        return ($indexing->noindex ? 'noindex' : 'index') . ', ' . ($indexing->nofollow ? 'nofollow' : 'follow');
    }
}
