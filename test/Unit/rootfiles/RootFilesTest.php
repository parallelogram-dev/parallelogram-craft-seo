<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use parallelogram\seo\rootfiles\DefaultBodies;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFiles;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;

/**
 * @internal
 */
#[CoversClass(RootFiles::class)]
#[UsesClass(RootFile::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class RootFilesTest extends TestCase
{
    /**
     * @param list<RootFile> $files
     *
     * @return list<string>
     */
    private static function paths(array $files): array
    {
        return array_map(static fn(RootFile $file): string => $file->path, $files);
    }

    #[Test]
    public function addsFilesFromConfigAfterTheBuiltInOnes(): void
    {
        static::assertSame(
            ['robots.txt', 'humans.txt', 'llms.txt', '.well-known/security.txt', 'ads.txt', 'app-ads.txt'],
            self::paths(RootFiles::fromConfig(['uid-1' => ['handle' => 'appAds', 'path' => 'app-ads.txt']])->files),
        );
    }

    #[Test]
    public function appliesConfigToABuiltInFile(): void
    {
        static::assertSame(
            ['production'],
            RootFiles::fromConfig(['uid-1' => ['handle' => 'robots', 'environments' => ['production']]])
                ->byHandle('robots')
                ?->environments,
        );
    }

    #[Test]
    public function findsAFileByHandleOrPath(): void
    {
        $files = RootFiles::fromConfig(null);

        static::assertSame(
            ['humans', 'security', null, null],
            [
                $files->byHandle('humans')?->handle,
                $files->byPath('/.well-known/security.txt')?->handle,
                $files->byHandle('nothing'),
                $files->byPath('nothing.txt'),
            ],
        );
    }

    #[Test]
    public function knowsWhichFilesAreBuiltIn(): void
    {
        static::assertSame([true, false], [RootFiles::isBuiltIn('llms'), RootFiles::isBuiltIn('appAds')]);
    }

    #[Test]
    public function servesRobotsHumansAndLlmsByDefault(): void
    {
        static::assertSame(
            [DefaultBodies::ROBOTS, DefaultBodies::HUMANS, DefaultBodies::LLMS, '', ''],
            array_map(static fn(RootFile $file): string => $file->defaultBody, RootFiles::builtIn()),
        );
    }

    #[Test]
    public function skipsEntriesItCannotRead(): void
    {
        static::assertSame(
            self::paths(RootFiles::builtIn()),
            self::paths(RootFiles::fromConfig([
                3       => ['path' => 'x.txt'],
                'bad'   => ['path' => '../x'],
                'empty' => 'x',
            ])->files),
        );
    }
}
