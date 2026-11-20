<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\values\Days;
use parallelogram\seo\values\OpeningHours;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_keys;

/**
 * @internal
 */
#[CoversClass(OpeningHours::class)]
#[CoversClass(Days::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class OpeningHoursTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideRowsWithoutHours(): array
    {
        return [
            'no days'          => [['days' => '', 'opens' => '09:00', 'closes' => '17:00']],
            'unknown days'     => [['days' => 'Funday', 'opens' => '09:00', 'closes' => '17:00']],
            'no opening time'  => [['days' => 'Monday', 'opens' => '', 'closes' => '17:00']],
            'a bad close time' => [['days' => 'Monday', 'opens' => '09:00', 'closes' => '25:00']],
            'bad minutes'      => [['days' => 'Monday', 'opens' => '09:60', 'closes' => '17:00']],
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    #[Test]
    #[DataProvider('provideRowsWithoutHours')]
    public function leavesOutRowsWithoutDaysOrValidTimes(array $row): void
    {
        static::assertNull(OpeningHours::fromArray($row));
    }

    #[Test]
    public function offersCommonDayRangesThenEachDay(): void
    {
        static::assertSame(
            [
                'Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
                'Monday,Tuesday,Wednesday,Thursday,Friday',
                'Saturday,Sunday',
                ...Days::ALL,
            ],
            array_keys(Days::choices()),
        );
    }

    #[Test]
    public function readsDaysInWeekOrderFromAListOrCommaSeparatedText(): void
    {
        static::assertSame(
            [['Monday', 'Sunday'], ['Tuesday', 'Friday'], []],
            [Days::from('Sunday, Monday'), Days::from(['Friday', 'Tuesday', 'Nope']), Days::from(null)],
        );
    }

    #[Test]
    public function readsRowsPaddingTheHourAndSkippingOthers(): void
    {
        static::assertEquals(
            [new OpeningHours(['Monday', 'Tuesday'], '09:00', '17:30')],
            OpeningHours::listFrom([
                ['days' => 'Monday,Tuesday', 'opens' => ' 9:00 ', 'closes' => '17:30'],
                ['days' => 'Monday', 'opens' => 'nine', 'closes' => '17:30'],
                'not a row',
            ]),
        );
    }

    #[Test]
    public function writesItselfForStorageTheFormAndSchemaOrg(): void
    {
        $hours = new OpeningHours(['Saturday', 'Sunday'], '10:00', '14:00');

        static::assertEquals(
            [
                $hours,
                ['days' => 'Saturday,Sunday', 'opens' => '10:00', 'closes' => '14:00'],
                [
                    '@type'     => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Saturday', 'Sunday'],
                    'opens'     => '10:00',
                    'closes'    => '14:00',
                ],
            ],
            [OpeningHours::fromArray($hours->toArray()), $hours->toRow(), $hours->toSchema()],
        );
    }
}
