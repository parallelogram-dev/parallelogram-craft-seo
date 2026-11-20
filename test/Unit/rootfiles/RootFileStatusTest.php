<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFileStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;
use function array_unique;
use function count;

/**
 * @internal
 */
#[CoversClass(RootFileStatus::class)]
#[UsesClass(RootFile::class)]
#[Group('unit')]
final class RootFileStatusTest extends TestCase
{
    /**
     * @return array<string, array{string, string|null, RootFileStatus, bool, bool}>
     */
    public static function provideStatuses(): array
    {
        return [
            'default text'                  => ['User-agent: *', null, RootFileStatus::Default, true, false],
            'customised'                    => ['User-agent: *', 'Disallow: /x', RootFileStatus::Custom, true, false],
            'switched off'                  => ['User-agent: *', '', RootFileStatus::Off, false, true],
            'switched off, with whitespace' => ['User-agent: *', " \n", RootFileStatus::Off, false, true],
            'no default text'               => ['', null, RootFileStatus::Empty, false, false],
            'off, with no default text'     => ['', '', RootFileStatus::Off, false, false],
        ];
    }

    #[Test]
    #[DataProvider('provideStatuses')]
    public function knowsWhetherAFileIsOnAndWhetherItCanBeSwitchedBackOn(
        string $default,
        ?string $saved,
        RootFileStatus $status,
        bool $on,
        bool $canSwitchOn,
    ): void {
        $file = new RootFile('robots', 'robots.txt', defaultBody: $default);

        static::assertSame([$status, $on, $canSwitchOn], [
            RootFileStatus::for($file, $saved),
            RootFileStatus::for($file, $saved)->isOn(),
            RootFileStatus::for($file, $saved)->canSwitchOn($file),
        ]);
    }

    #[Test]
    public function labelsEveryStatusDifferently(): void
    {
        $labels = array_map(static fn(RootFileStatus $status): string => $status->label(), RootFileStatus::cases());

        static::assertCount(count(RootFileStatus::cases()), array_unique($labels));
    }
}
