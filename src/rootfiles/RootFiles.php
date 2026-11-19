<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use parallelogram\seo\support\Read;

use function array_keys;
use function array_values;

/**
 * Every root file a site can serve: the built-in ones, changed or joined by
 * files in project config.
 *
 * @api
 */
final readonly class RootFiles
{
    /**
     * @param list<RootFile> $files
     */
    public function __construct(
        public array $files,
    ) {}

    /**
     * robots.txt, humans.txt, llms.txt, security.txt and ads.txt, served
     * everywhere. security.txt and ads.txt have no default body, so they
     * aren't served until a site has one.
     *
     * @return list<RootFile>
     */
    public static function builtIn(): array
    {
        return [
            new RootFile(RootFile::ROBOTS, path: 'robots.txt', defaultBody: DefaultBodies::ROBOTS),
            new RootFile('humans', path: 'humans.txt', defaultBody: DefaultBodies::HUMANS),
            new RootFile('llms', path: 'llms.txt', defaultBody: DefaultBodies::LLMS),
            new RootFile('security', path: '.well-known/security.txt'),
            new RootFile('ads', path: 'ads.txt'),
        ];
    }

    /**
     * The built-in files with project config's changes applied, followed by
     * the files config adds. Config entries are keyed by UID and name their
     * file's handle; entries that can't be read are skipped.
     */
    public static function fromConfig(mixed $config): self
    {
        $files = [];

        foreach (self::builtIn() as $file) {
            $files[$file->handle] = $file;
        }

        $entries = Read::array($config);

        foreach (array_keys($entries) as $key) {
            $data   = Read::array($entries[$key] ?? null);
            $handle = Read::string($data['handle'] ?? null);
            $file   = RootFile::fromConfig($handle, $data, $files[$handle] ?? null);

            if (null !== $file) {
                $files[$file->handle] = $file;
            }
        }

        return new self(array_values($files));
    }

    public static function isBuiltIn(string $handle): bool
    {
        foreach (self::builtIn() as $file) {
            if ($handle === $file->handle) {
                return true;
            }
        }

        return false;
    }

    public function byHandle(string $handle): ?RootFile
    {
        foreach ($this->files as $file) {
            if ($handle === $file->handle) {
                return $file;
            }
        }

        return null;
    }

    public function byPath(string $path): ?RootFile
    {
        $path = RootFile::path($path);

        foreach ($this->files as $file) {
            if ($path === $file->path) {
                return $file;
            }
        }

        return null;
    }
}
