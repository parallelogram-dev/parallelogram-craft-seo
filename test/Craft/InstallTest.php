<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\migrations\Install;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Dropping and recreating the table commits any open transaction (MySQL
 * runs DDL outside them), so this test doesn't use one; it leaves the table
 * in place, empty, as an install would.
 *
 * @internal
 */
#[CoversClass(Install::class)]
#[Group('integration')]
#[Group('craft')]
final class InstallTest extends TestCase
{
    #[Test]
    public function createsAndDropsTheValuesTable(): void
    {
        $db      = Craft::$app->getDb();
        $install = new Install(['compact' => true]);

        $install->safeDown();
        $dropped = null !== $db->getTableSchema(DbSiteValuesRepository::TABLE, refresh: true);
        $install->safeUp();
        $created = null !== $db->getTableSchema(DbSiteValuesRepository::TABLE, refresh: true);

        static::assertSame([false, true, true], [$dropped, $created, $install->safeUp()]);
    }
}
