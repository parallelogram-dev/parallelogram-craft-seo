<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function array_filter;
use function array_slice;
use function array_values;
use function explode;
use function implode;
use function in_array;
use function is_array;

/**
 * Days of the week for opening hours, in schema.org's names: reading them
 * from a form or saved data, and the choices the CP offers.
 *
 * @api
 */
final class Days
{
    public const array ALL = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    /**
     * The CP's choices, as the comma-separated values a row submits, with
     * labels.
     *
     * @return array<string, string>
     */
    public static function choices(): array
    {
        $choices = [
            implode(',', self::ALL)                                    => 'Every day',
            implode(',', array_slice(self::ALL, offset: 0, length: 5)) => 'Monday to Friday',
            'Saturday,Sunday'                                          => 'Saturday and Sunday',
        ];

        foreach (self::ALL as $day) {
            $choices[$day] = $day;
        }

        return $choices;
    }

    /**
     * The known days in a list or comma-separated text, in week order.
     *
     * @return list<string>
     */
    public static function from(mixed $given): array
    {
        $given = is_array($given) ? Read::strings($given) : Read::strings(explode(',', Read::string($given)));

        return array_values(array_filter(self::ALL, static fn(string $day): bool => in_array(
            $day,
            $given,
            strict: true,
        )));
    }
}
