<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\db\Table;
use craft\elements\Entry;
use craft\helpers\UrlHelper;
use Override;
use parallelogram\seo\craft\Crumbs;
use parallelogram\seo\craft\IndexPages;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Finding a profile's index page by entry UID or site URI. The sandbox's
 * section has no URI format, so the index page gets its URI directly in the
 * database, and its entry type has no title field, so its title is blank.
 *
 * @internal
 */
#[CoversClass(IndexPages::class)]
#[CoversClass(Crumbs::class)]
#[Group('integration')]
#[Group('craft')]
final class IndexPagesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    private static function siteId(): int
    {
        return (int) Craft::$app->getSites()->getPrimarySite()->id;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsNothingForABlankUnknownOrUrlLessIndexPage(): void
    {
        $noUrl = $this->page('Drafting', uri: null);

        static::assertSame(
            [null, null, null, null],
            [
                Crumbs::index('', self::siteId()),
                Crumbs::index('nowhere', self::siteId()),
                Crumbs::index('00000000-0000-4000-8000-000000000000', self::siteId()),
                Crumbs::index((string) $noUrl->uid, self::siteId()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsTheIndexPageByLinkReferenceOrAddress(): void
    {
        $projects = $this->page('Projects', uri: 'projects');
        $crumb    = new Crumb((string) $projects->title, UrlHelper::siteUrl('projects', siteId: self::siteId()));

        static::assertEquals(
            [$crumb, $crumb, $crumb, $crumb],
            [
                Crumbs::index('{entry:' . (string) $projects->uid . ':url}', self::siteId()),
                Crumbs::index('{entry:' . (int) $projects->id . '@' . self::siteId() . ':url}', self::siteId()),
                Crumbs::index('/projects', self::siteId()),
                Crumbs::index('https://example.com/projects/', self::siteId()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsTheIndexPageByUidOrUri(): void
    {
        $projects = $this->page('Projects', uri: 'projects');
        $crumb    = new Crumb((string) $projects->title, UrlHelper::siteUrl('projects', siteId: self::siteId()));

        static::assertEquals(
            [$crumb, $crumb],
            [Crumbs::index((string) $projects->uid, self::siteId()), Crumbs::index('projects', self::siteId())],
        );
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

    /**
     * @throws Throwable
     */
    private function page(string $title, ?string $uri): Entry
    {
        $entry = $this->makePage($title);
        Craft::$app->getDb()
            ->createCommand()
            ->update(
                Table::ELEMENTS_SITES,
                ['uri' => $uri],
                ['elementId' => $entry->id, 'siteId' => $entry->siteId],
            )
            ->execute();

        return $entry;
    }
}
