<?php

declare(strict_types=1);

namespace parallelogram\seo\migrations;

use Craft;
use craft\db\Migration;
use craft\db\Table;
use Override;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\ProfileConfig;

/**
 * Creates the site values and root-file bodies tables. Uninstalling drops
 * them and removes the plugin's profiles and root files from project config.
 *
 * @internal
 */
final class Install extends Migration
{
    #[Override]
    public function safeDown(): bool
    {
        $this->dropTableIfExists(DbRootFileBodies::TABLE);
        $this->dropTableIfExists(DbSiteValuesRepository::TABLE);
        Craft::$app->getProjectConfig()->remove(ProfileConfig::ROOT, message: 'Uninstall Parallelogram SEO');

        return true;
    }

    #[Override]
    public function safeUp(): bool
    {
        $this->createSiteValues();
        $this->createRootFiles();

        return true;
    }

    private function createRootFiles(): void
    {
        if ($this->db->tableExists(DbRootFileBodies::TABLE)) {
            return;
        }

        $this->createTable(DbRootFileBodies::TABLE, [
            'id'          => $this->primaryKey(),
            'siteId'      => $this->integer()->notNull(),
            'handle'      => $this->string(64)->notNull(),
            'body'        => $this->mediumText()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid'         => $this->uid(),
        ]);
        $this->createIndex(null, DbRootFileBodies::TABLE, ['siteId', 'handle'], unique: true);
        $this->addForeignKey(null, DbRootFileBodies::TABLE, ['siteId'], Table::SITES, ['id'], delete: 'CASCADE');
    }

    private function createSiteValues(): void
    {
        if ($this->db->tableExists(DbSiteValuesRepository::TABLE)) {
            return;
        }

        $this->createTable(DbSiteValuesRepository::TABLE, [
            'id'                 => $this->primaryKey(),
            'siteId'             => $this->integer()->notNull(),
            'siteName'           => $this->string()->notNull()->defaultValue(''),
            'defaultDescription' => $this->text(),
            'defaultImageId'     => $this->integer(),
            'titlePattern'       => $this->string()->notNull(),
            'descriptionPattern' => $this->string()->notNull(),
            'identity'           => $this->text(),
            'tracking'           => $this->text(),
            'dateCreated'        => $this->dateTime()->notNull(),
            'dateUpdated'        => $this->dateTime()->notNull(),
            'uid'                => $this->uid(),
        ]);
        $this->createIndex(null, DbSiteValuesRepository::TABLE, ['siteId'], unique: true);
        $this->addForeignKey(null, DbSiteValuesRepository::TABLE, ['siteId'], Table::SITES, ['id'], delete: 'CASCADE');
        $this->addForeignKey(
            null,
            DbSiteValuesRepository::TABLE,
            ['defaultImageId'],
            Table::ELEMENTS,
            ['id'],
            delete: 'SET NULL',
        );
    }
}
