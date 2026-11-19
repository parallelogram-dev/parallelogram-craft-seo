<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\models\Site;
use parallelogram\craftkit\cache\Tag;
use parallelogram\craftkit\cache\TagCollectorInterface;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFileBodiesInterface;
use parallelogram\seo\rootfiles\Serving;
use Twig\Error\Error;
use yii\base\Exception;

use function md5;
use function trim;

/**
 * Serves a site's root files.
 *
 * - Outside the live environment robots.txt always disallows everything.
 * - A file isn't served (null) in environments it isn't enabled for, or
 *   when the site's body, or the default it falls back to, is empty.
 * - Rendered bodies are cached with the site's tag, the file's tags and the
 *   tags of any entries they list.
 * - When a body fails to render, dev mode shows the error. Otherwise the
 *   error is logged and the file's default body is served instead, or
 *   nothing when it has none or the body was the default.
 *
 * @internal
 */
final readonly class RootFileService
{
    public function __construct(
        private RootFileBodiesInterface $bodies,
        private RootFileRenderer $renderer,
        private TaggedCache $cache,
        private TagCollectorInterface $collector,
    ) {}

    /**
     * @throws Error When the body fails to render in dev mode.
     * @throws Exception When the sitemap's URL can't be made.
     */
    public function serve(RootFile $file, Site $site, Serving $serving): ?string
    {
        if (! $serving->live && RootFile::ROBOTS === $file->handle) {
            return RootFile::LOCKED_ROBOTS;
        }

        if (! $file->isServedIn($serving->environment)) {
            return null;
        }

        $body = $this->bodies->find((int) $site->id, $file->handle) ?? $file->defaultBody;

        try {
            return $this->rendered($file, $site, $body);
        } catch (Error $error) {
            if ($serving->devMode) {
                throw $error;
            }

            return $this->fallback($file, $site, $body, $error);
        }
    }

    /**
     * Logs the error and renders the file's default body instead, unless
     * the body that failed was the default.
     *
     * @throws Error
     * @throws Exception
     */
    private function fallback(RootFile $file, Site $site, string $body, Error $error): ?string
    {
        Craft::error("Couldn't render {$file->path} for {$site->handle}: {$error->getMessage()}", category: 'p-seo');

        return $body === $file->defaultBody ? null : $this->rendered($file, $site, $file->defaultBody);
    }

    /**
     * @throws Error
     * @throws Exception
     */
    private function rendered(RootFile $file, Site $site, string $body): ?string
    {
        if ('' === trim($body)) {
            return null;
        }

        $siteId = (int) $site->id;

        return $this->cache->remember(
            "root-file:{$siteId}:{$file->handle}:" . md5($body) . ':' . UrlScope::key($siteId),
            /**
             * @throws Error
             * @throws Exception
             */
            function () use ($file, $site, $body, $siteId): string {
                $this->collector->collect([
                    Tag::site($siteId),
                    RootFile::tag($file->handle),
                    RootFile::tag($file->handle, $siteId),
                ]);

                return $this->renderer->render($body, $site);
            },
        );
    }
}
