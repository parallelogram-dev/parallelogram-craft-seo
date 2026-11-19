<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\db\Query;
use craft\helpers\Db;
use Override;
use parallelogram\seo\rootfiles\RootFileBodiesInterface;
use parallelogram\seo\support\Read;
use yii\db\Exception;

/**
 * Keeps root-file bodies in the `pseo_root_files` table, one row per site
 * and file.
 *
 * @internal
 */
final readonly class DbRootFileBodies implements RootFileBodiesInterface
{
    public const string TABLE = '{{%pseo_root_files}}';

    #[Override]
    public function find(int $siteId, string $handle): ?string
    {
        $body = (new Query())->select('body')
            ->from(self::TABLE)
            ->where(['siteId' => $siteId, 'handle' => $handle])
            ->scalar();

        return false === $body ? null : Read::scalar($body);
    }

    #[Override]
    public function forSite(int $siteId): array
    {
        $bodies = [];

        foreach ((new Query())->select(['handle', 'body'])
            ->from(self::TABLE)
            ->where(['siteId' => $siteId])
            ->all() as $row) {
            $bodies[Read::scalar($row['handle'] ?? null)] = Read::scalar($row['body'] ?? null);
        }

        return $bodies;
    }

    /**
     * @throws Exception When the row can't be deleted.
     */
    #[Override]
    public function reset(int $siteId, string $handle): void
    {
        Db::delete(self::TABLE, ['siteId' => $siteId, 'handle' => $handle]);
    }

    /**
     * @throws Exception When the row can't be written.
     */
    #[Override]
    public function save(int $siteId, string $handle, string $body): void
    {
        Db::upsert(self::TABLE, ['siteId' => $siteId, 'handle' => $handle, 'body' => $body], ['body' => $body]);
    }
}
