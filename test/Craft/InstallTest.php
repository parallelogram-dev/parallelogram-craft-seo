<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\migrations\Install;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Dropping and recreating the tables commits any open transaction (MySQL
 * runs DDL outside them), so this test doesn't use one; it leaves the tables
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
    public function createsAndDropsItsTables(): void
    {
        $db      = Craft::$app->getDb();
        $install = new Install(['compact' => true]);
        $exists  = /**
         * @return list<bool>
         */ static fn(): array => [
            null !== $db->getTableSchema(DbSiteValuesRepository::TABLE, refresh: true),
            null !== $db->getTableSchema(DbRootFileBodies::TABLE, refresh: true),
        ];

        $install->safeDown();
        $dropped = $exists();
        $install->safeUp();
        $created = $exists();

        static::assertSame([[false, false], [true, true], true], [$dropped, $created, $install->safeUp()]);
    }
}
