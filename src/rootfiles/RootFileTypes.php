<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use parallelogram\seo\support\Read;

use function explode;
use function is_string;
use function ltrim;
use function pathinfo;
use function preg_match;
use function preg_replace;
use function str_contains;
use function strtolower;
use function trim;

use const PATHINFO_EXTENSION;
use const PATHINFO_FILENAME;

/**
 * The kinds of root file editors can add, each filling in its path, content
 * type and starter text so the editor only adds what's theirs, and the
 * handle made from the path.
 *
 * - Android app links: `.well-known/assetlinks.json`
 * - Apple app links: `.well-known/apple-app-site-association`
 * - A site verification file from Google, Bing or Pinterest: the file name
 *   and contents they give you
 * - app-ads.txt
 * - Custom (Advanced): any path and content type
 *
 * @api
 */
final class RootFileTypes
{
    public const string ANDROID = 'android';

    public const string APPLE = 'apple';

    public const string APP_ADS = 'app-ads';

    public const string CUSTOM = 'custom';

    public const string VERIFICATION = 'verification';

    private const string ANDROID_BODY = <<<'JSON'
        [{
          "relation": ["delegate_permission/common.handle_all_urls"],
          "target": {
            "namespace": "android_app",
            "package_name": "com.example.app",
            "sha256_cert_fingerprints": ["AA:BB:CC:…"]
          }
        }]

        JSON;

    private const string APPLE_BODY = <<<'JSON'
        {"applinks": {"details": [{"appIDs": ["TEAMID.com.example.app"], "components": [{"/": "/*"}]}]}}

        JSON;

    private const string APP_ADS_BODY = "# Who may sell ads in your apps, one line each, e.g.\n# google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0\n";

    private const string JSON = 'application/json';

    /**
     * The kinds for the CP's picker, with Custom last (Advanced only).
     *
     * @return array<string, string> Labels by kind.
     */
    public static function choices(): array
    {
        return [
            self::ANDROID      => 'Android app links (assetlinks.json)',
            self::APPLE        => 'Apple app links (apple-app-site-association)',
            self::VERIFICATION => 'Site verification file (Google, Bing or Pinterest)',
            self::APP_ADS      => 'app-ads.txt',
            self::CUSTOM       => 'Custom',
        ];
    }

    /**
     * A handle for a path that no other file has: its name without the
     * extension, in lower case, letters, numbers and dashes, starting with a
     * letter.
     */
    public static function handleFor(string $path, RootFiles $existing): string
    {
        $base = trim(
            strtolower((string) preg_replace(
                '/[^A-Za-z0-9]+/',
                replacement: '-',
                subject: pathinfo($path, PATHINFO_FILENAME),
            )),
            characters: '-',
        );
        $base   = 1 === preg_match('/^[a-z]/', $base) ? $base : trim("file-{$base}", characters: '-');
        $handle = $base;
        $suffix = 2;

        while (null !== $existing->byHandle($handle)) {
            $handle = "{$base}-{$suffix}";
            ++$suffix;
        }

        return $handle;
    }

    /**
     * The file and its starter text for a kind and the editor's input
     * (`name` and `code` for a verification file, `path` and `contentType`
     * for a custom one, and optionally `environments`), or why it can't be
     * added.
     *
     * @param array<array-key, mixed> $input
     */
    public static function make(string $kind, array $input, RootFiles $existing): RootFileDraft|string
    {
        $draft = match ($kind) {
            self::ANDROID      => ['.well-known/assetlinks.json', self::JSON, ''],
            self::APPLE        => ['.well-known/apple-app-site-association', self::JSON, ''],
            self::APP_ADS      => ['app-ads.txt', RootFile::DEFAULT_CONTENT_TYPE, ''],
            self::VERIFICATION => self::verification($input),
            self::CUSTOM       => [
                Read::string($input['path'] ?? null),
                trim(Read::string($input['contentType'] ?? null)),
                '',
            ],
            default            => 'Choose what kind of file to add.',
        };

        return is_string($draft) ? $draft : self::draft($draft, $input, $existing);
    }

    /**
     * The example text a new file of this kind starts with in its editor,
     * to be filled in before it's saved, or "" for none.
     */
    public static function starter(string $kind): string
    {
        return match ($kind) {
            self::ANDROID => self::ANDROID_BODY,
            self::APPLE   => self::APPLE_BODY,
            self::APP_ADS => self::APP_ADS_BODY,
            default       => '',
        };
    }

    /**
     * @param array{string, string, string} $draft
     * @param array<array-key, mixed> $input
     */
    private static function draft(array $draft, array $input, RootFiles $existing): RootFileDraft|string
    {
        [$given, $contentType, $body] = $draft;
        $path = RootFile::path($given);

        if (null === $path) {
            return 'Paths are relative to the site root, such as .well-known/security.txt, with letters, numbers, dots, dashes and underscores.';
        }

        if (null !== $existing->byPath($path)) {
            return "There’s already a file at /{$path}.";
        }

        $environments = Read::strings(explode(',', Read::string($input['environments'] ?? null)));

        return new RootFileDraft(
            new RootFile(
                self::handleFor($path, $existing),
                $path,
                '' === $contentType ? RootFile::DEFAULT_CONTENT_TYPE : $contentType,
                [] === $environments ? [RootFile::ALL_ENVIRONMENTS] : $environments,
            ),
            $body,
        );
    }

    /**
     * A verification file's path, content type (from its extension) and
     * contents, or why it can't be made.
     *
     * @param array<array-key, mixed> $input
     *
     * @return array{string, string, string}|string
     */
    private static function verification(array $input): array|string
    {
        $name = ltrim(trim(Read::string($input['name'] ?? null)), characters: '/');
        $code = trim(Read::string($input['code'] ?? null));

        if ('' === $name || str_contains($name, '/') || '' === $code) {
            return 'Paste the file name and its contents exactly as the search engine gives them.';
        }

        $contentType = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'html', 'htm' => 'text/html; charset=UTF-8',
            'xml'         => 'application/xml; charset=UTF-8',
            default       => RootFile::DEFAULT_CONTENT_TYPE,
        };

        return [$name, $contentType, "{$code}\n"];
    }
}
