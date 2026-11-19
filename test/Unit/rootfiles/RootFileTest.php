<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RootFile::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class RootFileTest extends TestCase
{
    /**
     * @return array<string, array{list<string>, string, bool}>
     */
    public static function provideEnvironments(): array
    {
        return [
            'everywhere'      => [['*'], 'staging', true],
            'named here'      => [['production', 'staging'], 'staging', true],
            'named elsewhere' => [['production'], 'staging', false],
            'nowhere'         => [[], 'production', false],
        ];
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function providePaths(): array
    {
        return [
            'plain file'          => ['robots.txt', 'robots.txt'],
            'nested file'         => ['.well-known/security.txt', '.well-known/security.txt'],
            'leading slash'       => ['/ads.txt', 'ads.txt'],
            'surrounding space'   => [' humans.txt ', 'humans.txt'],
            'empty'               => ['', null],
            'parent directory'    => ['../etc/passwd', null],
            'double dots in name' => ['a..txt', null],
            'empty segment'       => ['a//b.txt', null],
            'space inside'        => ['my file.txt', null],
            'query string'        => ['robots.txt?x=1', null],
        ];
    }

    #[Test]
    public function aBuiltInFileKeepsItsPathAndDefaultBody(): void
    {
        $builtIn = new RootFile('robots', path: 'robots.txt', environments: ['production'], defaultBody: 'Body');

        static::assertEquals(
            new RootFile('robots', 'robots.txt', 'text/plain', ['production'], 'Body'),
            RootFile::fromConfig('robots', ['path' => 'elsewhere.txt', 'contentType' => 'text/plain'], $builtIn),
        );
    }

    #[Test]
    public function configCanChangeABuiltInFilesEnvironments(): void
    {
        $builtIn = new RootFile('ads', path: 'ads.txt');

        static::assertSame(
            ['staging'],
            RootFile::fromConfig('ads', ['environments' => ['staging', '']], $builtIn)?->environments,
        );
    }

    /**
     * @param list<string> $environments
     */
    #[Test]
    #[DataProvider('provideEnvironments')]
    public function isServedInTheEnvironmentsItNames(array $environments, string $environment, bool $served): void
    {
        static::assertSame(
            $served,
            (new RootFile('x', 'x.txt', environments: $environments))->isServedIn($environment),
        );
    }

    #[Test]
    #[DataProvider('providePaths')]
    public function keepsOnlyPathsASiteCanServe(string $path, ?string $expected): void
    {
        static::assertSame($expected, RootFile::path($path));
    }

    #[Test]
    public function readsAnAddedFileWithDefaults(): void
    {
        static::assertEquals(
            new RootFile('assetLinks', '.well-known/assetlinks.json'),
            RootFile::fromConfig('assetLinks', ['path' => '/.well-known/assetlinks.json', 'contentType' => ' ']),
        );
    }

    #[Test]
    public function refusesBadHandlesAndPaths(): void
    {
        static::assertSame(
            [null, null, null],
            [
                RootFile::fromConfig('1st', ['path' => 'a.txt']),
                RootFile::fromConfig('with space', ['path' => 'a.txt']),
                RootFile::fromConfig('ok', ['path' => '../a.txt']),
            ],
        );
    }

    #[Test]
    public function tagsEachSitesBodyAndTheFileAsAWhole(): void
    {
        static::assertSame(
            ['p::seo-root-file:robots', 'p::seo-root-file:robots:2'],
            [RootFile::tag('robots'), RootFile::tag('robots', siteId: 2)],
        );
    }

    #[Test]
    public function writesItsStructureToConfig(): void
    {
        static::assertSame(
            [
                'handle'       => 'llms',
                'path'         => 'llms.txt',
                'contentType'  => 'text/markdown',
                'environments' => ['production'],
            ],
            (new RootFile('llms', 'llms.txt', 'text/markdown', ['production'], 'Body'))->toConfig(),
        );
    }
}
