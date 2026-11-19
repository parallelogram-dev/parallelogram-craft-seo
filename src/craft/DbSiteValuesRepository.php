<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\db\Query;
use craft\helpers\Db;
use craft\helpers\Json;
use Override;
use parallelogram\seo\support\Read;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\SiteValuesRepositoryInterface;
use yii\db\Exception;

/**
 * Keeps site values in the `pseo_site_values` table, one row per site.
 *
 * @internal
 */
final readonly class DbSiteValuesRepository implements SiteValuesRepositoryInterface
{
    public const string TABLE = '{{%pseo_site_values}}';

    #[Override]
    public function forSite(int $siteId): SiteValues
    {
        $row = Read::array(
            (new Query())->from(self::TABLE)
                ->where(['siteId' => $siteId])
                ->one(),
        );

        return SiteValues::fromArray([
            'identity' => Json::decodeIfJson(Read::string($row['identity'] ?? null)),
            'tracking' => Json::decodeIfJson(Read::string($row['tracking'] ?? null)),
        ] + $row);
    }

    /**
     * @throws Exception When the row can't be written.
     */
    #[Override]
    public function save(int $siteId, SiteValues $values): void
    {
        $columns             = $values->toArray();
        $columns['identity'] = Json::encode($values->identity->toArray());
        $columns['tracking'] = Json::encode($values->tracking->toArray());

        Db::upsert(self::TABLE, ['siteId' => $siteId] + $columns, $columns);
    }
}
