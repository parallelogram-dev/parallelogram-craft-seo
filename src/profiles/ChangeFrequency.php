<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

/**
 * How often a page is likely to change, as the sitemap protocol words it.
 *
 * @api
 */
enum ChangeFrequency: string
{
    case Always  = 'always';
    case Daily   = 'daily';
    case Hourly  = 'hourly';
    case Monthly = 'monthly';
    case Never   = 'never';
    case Weekly  = 'weekly';
    case Yearly  = 'yearly';
}
