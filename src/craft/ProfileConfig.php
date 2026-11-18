<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\events\ConfigEvent;
use craft\services\ProjectConfig;
use parallelogram\craftkit\cache\InvalidatorInterface;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileSet;
use parallelogram\seo\support\Read;
use yii\base\ErrorException;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\base\NotSupportedException;
use yii\web\ServerErrorHttpException;

use function array_filter;
use function array_map;
use function array_unique;
use function array_values;

/**
 * Profiles in project config, under `pSeo.profiles.{uid}`. When one is
 * added, changed or removed (including by a deploy applying project
 * config), everything resolved through its section, entry type, category
 * group or product type is purged.
 *
 * @internal
 */
final readonly class ProfileConfig
{
    public const string PATH = self::ROOT . '.profiles';

    public const string ROOT = 'pSeo';

    public function __construct(
        private ProjectConfig $config,
        private InvalidatorInterface $invalidator,
    ) {}

    public function all(): ProfileSet
    {
        return ProfileSet::fromConfig($this->config->get(self::PATH));
    }

    /**
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException
     */
    public function delete(string $uid): void
    {
        $this->config->remove(self::PATH . ".{$uid}", "Delete SEO profile “{$uid}”");
    }

    /**
     * Purges the targets of the profile before and after the change.
     */
    public function handleChange(ConfigEvent $event): void
    {
        $uid  = $event->tokenMatches[0] ?? '';
        $tags = array_map(
            static fn(mixed $config): string => Profile::fromConfig($uid, Read::array($config))?->key->tag() ?? '',
            [$event->oldValue, $event->newValue],
        );

        $this->invalidator->invalidate(array_values(array_unique(array_filter(
            $tags,
            static fn(string $tag): bool => '' !== $tag,
        ))));
    }

    public function register(): void
    {
        $path    = self::PATH . '.{uid}';
        $handler = $this->handleChange(...);

        $this->config->onAdd($path, $handler)->onUpdate($path, $handler)->onRemove($path, $handler);
    }

    /**
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException
     */
    public function save(Profile $profile): void
    {
        $this->config->set(self::PATH . ".{$profile->uid}", $profile->toConfig(), "Save SEO profile “{$profile->uid}”");
    }
}
