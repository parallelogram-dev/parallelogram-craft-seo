<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\Services;
use parallelogram\seo\craft\ValuesPorter;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\ValuesTransfer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(ValuesPorter::class)]
#[CoversClass(Services::class)]
#[Group('integration')]
#[Group('craft')]
final class ValuesPorterTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function carriesEachSitesRootFileBodies(): void
    {
        (new DbRootFileBodies())->save(1, handle: 'ads', body: 'google.com, pub-1, DIRECT');
        $json = Services::porter()->export();
        (new DbRootFileBodies())->reset(1, handle: 'ads');
        Services::porter()->import($json);

        static::assertSame(['ads' => 'google.com, pub-1, DIRECT'], (new DbRootFileBodies())->forSite(1));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function exportsEverySiteByHandle(): void
    {
        (new DbSiteValuesRepository())->save(1, new SiteValues('IF'));

        static::assertEquals(['default' => new SiteValues('IF')], ValuesTransfer::import(Services::porter()->export()));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function importsSitesThatExistAndListsTheRest(): void
    {
        $skipped = Services::porter()->import(ValuesTransfer::export([
            'default'   => new SiteValues('Imported'),
            'elsewhere' => new SiteValues('Nowhere'),
        ]));

        static::assertSame([['elsewhere'], 'Imported'], [
            $skipped,
            (new DbSiteValuesRepository())->forSite(1)->siteName,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
