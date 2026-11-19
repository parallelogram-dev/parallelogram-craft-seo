<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use parallelogram\craftkit\cache\Tag;
use parallelogram\seo\support\Read;

use function array_key_exists;
use function in_array;
use function preg_match;
use function str_contains;
use function trim;

/**
 * A file served from the site root, such as robots.txt: where it lives, what
 * it is, and the environments that serve it. Its body is a per-site value.
 *
 * @api
 */
final readonly class RootFile
{
    /**
     * Served in every environment.
     */
    public const string ALL_ENVIRONMENTS = '*';

    public const string DEFAULT_CONTENT_TYPE = 'text/plain; charset=UTF-8';

    /**
     * What robots.txt says outside the live environment, whatever its body.
     */
    public const string LOCKED_ROBOTS = "User-agent: *\nDisallow: /\n";

    public const string ROBOTS = 'robots';

    /**
     * @param list<string> $environments Environment names that serve it, or `*` for all of them.
     */
    public function __construct(
        public string $handle,
        public string $path,
        public string $contentType = self::DEFAULT_CONTENT_TYPE,
        public array $environments = [self::ALL_ENVIRONMENTS],
        public string $defaultBody = '',
    ) {}

    /**
     * Reads a file from project config. A built-in file keeps its own path
     * and default body; config can change its content type and
     * environments. Null when the handle or path isn't usable.
     *
     * @param array<array-key, mixed> $config
     */
    public static function fromConfig(string $handle, array $config, ?self $builtIn = null): ?self
    {
        $path = $builtIn->path ?? self::path(Read::string($config['path'] ?? null));

        if (null === $path || 1 !== preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $handle)) {
            return null;
        }

        $contentType  = trim(Read::string($config['contentType'] ?? null));
        $environments = array_key_exists('environments', $config) ? Read::strings($config['environments']) : null;

        return new self(
            $handle,
            $path,
            '' === $contentType ? self::DEFAULT_CONTENT_TYPE : $contentType,
            $environments ?? $builtIn->environments ?? [self::ALL_ENVIRONMENTS],
            $builtIn->defaultBody ?? '',
        );
    }

    /**
     * A path relative to the site root, without leading or trailing slashes,
     * or null when it isn't one a site can serve.
     */
    public static function path(string $path): ?string
    {
        $path = trim($path, characters: " /\t\n");

        if (str_contains($path, '..') || 1 !== preg_match('#^[A-Za-z0-9._-]+(?:/[A-Za-z0-9._-]+)*$#', $path)) {
            return null;
        }

        return $path;
    }

    /**
     * The tag on everything rendered from this file: for one site's body, or
     * for every site when only the handle is given.
     */
    public static function tag(string $handle, ?int $siteId = null): string
    {
        return null === $siteId
            ? Tag::custom('seo-root-file', $handle)
            : Tag::custom('seo-root-file', $handle, $siteId);
    }

    public function isServedIn(string $environment): bool
    {
        return (
            in_array(self::ALL_ENVIRONMENTS, $this->environments, strict: true)
                || in_array($environment, $this->environments, strict: true)
        );
    }

    /**
     * @return array{handle: string, path: string, contentType: string, environments: list<string>}
     */
    public function toConfig(): array
    {
        return [
            'handle'       => $this->handle,
            'path'         => $this->path,
            'contentType'  => $this->contentType,
            'environments' => $this->environments,
        ];
    }
}
