<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\events\ConfigEvent;
use craft\helpers\StringHelper;
use craft\services\ProjectConfig;
use parallelogram\craftkit\cache\InvalidatorInterface;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFiles;
use parallelogram\seo\support\Read;
use yii\base\ErrorException;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\base\NotSupportedException;
use yii\web\ServerErrorHttpException;

use function array_keys;
use function array_values;

/**
 * Root files in project config, under `pSeo.rootFiles.{uid}`, each naming
 * its file's handle: changes to the built-in files and the files admins
 * add. When one is added, changed or removed (including by a deploy
 * applying project config), everything rendered from it on any site is
 * purged.
 *
 * @internal
 */
final readonly class RootFileConfig
{
    public const string PATH = ProfileConfig::ROOT . '.rootFiles';

    public function __construct(
        private ProjectConfig $config,
        private InvalidatorInterface $invalidator,
    ) {}

    public function all(): RootFiles
    {
        return RootFiles::fromConfig($this->config->get(self::PATH));
    }

    /**
     * Removes a file's entry: a file an admin added is gone, and a built-in
     * file is back to how it ships. Does nothing when it has no entry.
     *
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException
     */
    public function delete(string $handle): void
    {
        $uid = $this->uid($handle);

        if (null !== $uid) {
            $this->config->remove(self::PATH . ".{$uid}", "Remove root file “{$handle}”");
        }
    }

    /**
     * Purges the file before and after the change.
     */
    public function handleChange(ConfigEvent $event): void
    {
        $handles = [];

        foreach ([Read::array($event->oldValue), Read::array($event->newValue)] as $value) {
            $handle = Read::string($value['handle'] ?? null);

            if ('' !== $handle) {
                $handles[$handle] = RootFile::tag($handle);
            }
        }

        $this->invalidator->invalidate(array_values($handles));
    }

    public function register(): void
    {
        $path    = self::PATH . '.{uid}';
        $handler = $this->handleChange(...);

        $this->config->onAdd($path, $handler)->onUpdate($path, $handler)->onRemove($path, $handler);
    }

    /**
     * Saves a file's entry, replacing any entry it already has.
     *
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException
     * @throws \Exception When no UID can be generated.
     */
    public function save(RootFile $file): void
    {
        $uid = $this->uid($file->handle) ?? StringHelper::UUID();

        $this->config->set(self::PATH . ".{$uid}", $file->toConfig(), "Save root file “{$file->handle}”");
    }

    private function uid(string $handle): ?string
    {
        $entries = Read::array($this->config->get(self::PATH));

        foreach (array_keys($entries) as $uid) {
            if ($handle === (Read::array($entries[$uid] ?? null)['handle'] ?? null)) {
                return (string) $uid;
            }
        }

        return null;
    }
}
