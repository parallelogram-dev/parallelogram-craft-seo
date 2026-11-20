<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFileDraft;
use parallelogram\seo\rootfiles\RootFiles;
use parallelogram\seo\rootfiles\RootFileTypes;
use parallelogram\seo\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function json_decode;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;

/**
 * @internal
 */
#[CoversClass(RootFileTypes::class)]
#[CoversClass(RootFileDraft::class)]
#[UsesClass(RootFile::class)]
#[UsesClass(RootFiles::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class RootFileTypesTest extends TestCase
{
    /**
     * @return array<string, array{string, array<string, string>, string}>
     */
    public static function provideMistakes(): array
    {
        return [
            'no kind'                  => ['', [], 'Choose what kind of file to add.'],
            'verification, no name'    => [
                'verification',
                ['code' => 'abc'],
                'Paste the file name and its contents exactly as the search engine gives them.',
            ],
            'verification, no code'    => [
                'verification',
                ['name' => 'google1.html'],
                'Paste the file name and its contents exactly as the search engine gives them.',
            ],
            'verification in a folder' => [
                'verification',
                ['name' => 'a/google1.html', 'code' => 'x'],
                'Paste the file name and its contents exactly as the search engine gives them.',
            ],
            'a custom path going up'   => [
                'custom',
                ['path' => '../secret.txt'],
                'Paths are relative to the site root, such as .well-known/security.txt, with letters, numbers, dots, dashes and underscores.',
            ],
            'a path already served' => ['custom', ['path' => '/robots.txt'], 'There’s already a file at /robots.txt.'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideVerificationTypes(): array
    {
        return [
            'Google HTML' => ['google1234abcd.html', 'text/html; charset=UTF-8'],
            'Bing XML'    => ['BingSiteAuth.xml', 'application/xml; charset=UTF-8'],
            'plain text'  => ['pinterest-1234.txt', 'text/plain; charset=UTF-8'],
        ];
    }

    /**
     * @param array<string, string> $input
     */
    private static function make(string $kind, array $input = []): RootFileDraft
    {
        $draft = RootFileTypes::make($kind, $input, new RootFiles(RootFiles::builtIn()));
        static::assertInstanceOf(RootFileDraft::class, $draft);

        return $draft;
    }

    #[Test]
    public function addsACustomFileWithItsEnvironments(): void
    {
        $draft = self::make('custom', [
            'path'         => '/.well-known/change-password',
            'contentType'  => '',
            'environments' => 'production, staging,',
        ]);

        static::assertEquals(
            new RootFileDraft(
                new RootFile('change-password', '.well-known/change-password', environments: ['production', 'staging']),
                '',
            ),
            $draft,
        );
    }

    #[Test]
    public function addsAndroidAppLinksWithValidExampleJson(): void
    {
        $draft = self::make('android');

        static::assertSame(
            ['assetlinks', '.well-known/assetlinks.json', 'android_app'],
            [
                $draft->file->handle,
                $draft->file->path,
                json_decode(
                    RootFileTypes::starter('android'),
                    associative: true,
                    flags: JSON_THROW_ON_ERROR,
                )[0]['target']['namespace']
                    ?? null,
            ],
        );
    }

    #[Test]
    public function addsAppAdsTxtWithAnExampleComment(): void
    {
        $draft = self::make('app-ads');

        static::assertSame(
            ['app-ads', 'app-ads.txt', RootFile::DEFAULT_CONTENT_TYPE, '', true],
            [
                $draft->file->handle,
                $draft->file->path,
                $draft->file->contentType,
                $draft->body,
                str_starts_with(RootFileTypes::starter('app-ads'), '# '),
            ],
        );
    }

    #[Test]
    public function addsAppleAppLinksAsJsonServedEverywhereWithExampleText(): void
    {
        $draft = self::make('apple');

        static::assertSame(
            [
                'apple-app-site-association',
                '.well-known/apple-app-site-association',
                'application/json',
                ['*'],
                ['applinks'],
            ],
            [
                $draft->file->handle,
                $draft->file->path,
                $draft->file->contentType,
                $draft->file->environments,
                array_keys(Read::array(json_decode(
                    RootFileTypes::starter('apple'),
                    associative: true,
                    flags: JSON_THROW_ON_ERROR,
                ))),
            ],
        );
    }

    #[Test]
    #[DataProvider('provideVerificationTypes')]
    public function addsAVerificationFileWithTheContentTypeItsNameSuggests(string $name, string $contentType): void
    {
        $draft = self::make('verification', ['name' => " /{$name} ", 'code' => ' code-123 ']);

        static::assertSame([$name, $contentType, "code-123\n"], [
            $draft->file->path,
            $draft->file->contentType,
            $draft->body,
        ]);
    }

    #[Test]
    public function givesEachNewFileAHandleNoOtherFileHas(): void
    {
        $existing = new RootFiles([...RootFiles::builtIn(), new RootFile('robots-2', 'robots2.txt')]);

        static::assertSame(
            ['robots-3', 'file-2024', 'file', 'humans-txt'],
            [
                RootFileTypes::handleFor('a/robots.json', $existing),
                RootFileTypes::handleFor('2024.txt', $existing),
                RootFileTypes::handleFor('.htaccess', $existing),
                RootFileTypes::handleFor('Humans_TXT.md', $existing),
            ],
        );
    }

    #[Test]
    public function hasNoExampleTextForOtherKinds(): void
    {
        static::assertSame(['', ''], [RootFileTypes::starter('verification'), RootFileTypes::starter('custom')]);
    }

    #[Test]
    public function offersCustomFilesLast(): void
    {
        static::assertSame(
            ['android', 'apple', 'verification', 'app-ads', 'custom'],
            array_keys(RootFileTypes::choices()),
        );
    }

    /**
     * @param array<string, string> $input
     */
    #[Test]
    #[DataProvider('provideMistakes')]
    public function saysWhatIsWrongWithAFileItCannotAdd(string $kind, array $input, string $message): void
    {
        static::assertSame($message, RootFileTypes::make($kind, $input, new RootFiles(RootFiles::builtIn())));
    }
}
