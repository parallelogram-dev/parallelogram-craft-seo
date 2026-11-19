<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use parallelogram\seo\craft\Crumbs;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\test\TestAsset\Fake\TreeElement;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Breadcrumb trails for elements in and out of structures. Elements need a
 * booted Craft, so this runs in the Craft suite.
 *
 * @internal
 */
#[CoversClass(Crumbs::class)]
#[Group('integration')]
#[Group('craft')]
final class CrumbsTest extends TestCase
{
    private const string HOME = 'https://example.test/';

    private static function home(): Crumb
    {
        return new Crumb('IF Architecture', self::HOME);
    }

    private static function page(string $title, ?string $url, ?int $structureId = null): TreeElement
    {
        $page              = new TreeElement();
        $page->title       = $title;
        $page->pageUrl     = $url;
        $page->structureId = $structureId;

        return $page;
    }

    #[Test]
    public function followsAStructureFromTheHomePage(): void
    {
        $page          = self::page('Church House', url: 'https://example.test/projects/church-house', structureId: 1);
        $page->parents = [
            self::page('Home', url: self::HOME),
            self::page('Projects', url: 'https://example.test/projects'),
            self::page('Unlisted', url: null),
            ['not an element'],
        ];

        static::assertEquals(
            [
                self::home(),
                new Crumb('Projects', 'https://example.test/projects'),
                new Crumb('Church House', 'https://example.test/projects/church-house'),
            ],
            Crumbs::for($page, self::home(), url: 'https://example.test/projects/church-house'),
        );
    }

    #[Test]
    public function goesStraightToElementsOutsideStructures(): void
    {
        $page          = self::page('Contact', url: 'https://example.test/contact');
        $page->parents = [self::page('Ignored', url: 'https://example.test/ignored')];

        static::assertEquals(
            [self::home(), new Crumb('Contact', 'https://example.test/contact')],
            Crumbs::for($page, self::home(), url: 'https://example.test/contact'),
        );
    }

    #[Test]
    public function isJustTheHomePageForTheHomePageOrAPageWithoutAUrl(): void
    {
        static::assertEquals(
            [[self::home()], [self::home()]],
            [
                Crumbs::for(self::page('Home', url: self::HOME), self::home(), self::HOME),
                Crumbs::for(self::page('Draft', url: null), self::home(), url: null),
            ],
        );
    }

    #[Test]
    public function putsTheIndexPageBetweenTheHomePageAndThePage(): void
    {
        $page = self::page('Church House', url: 'https://example.test/projects/church-house');

        static::assertEquals(
            [
                self::home(),
                new Crumb('Projects', 'https://example.test/projects'),
                new Crumb('Church House', 'https://example.test/projects/church-house'),
            ],
            Crumbs::for(
                $page,
                self::home(),
                url: 'https://example.test/projects/church-house',
                index: new Crumb('Projects', 'https://example.test/projects'),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function recordsEachAncestorAsAnElementThePageUsed(): void
    {
        $elements      = Craft::$app->getElements();
        $projects      = self::page('Projects', url: 'https://example.test/projects');
        $projects->id  = 71;
        $page          = self::page('Church House', url: 'https://example.test/projects/church-house', structureId: 1);
        $page->parents = [$projects];

        $elements->startCollectingCacheInfo();
        Crumbs::for($page, self::home(), url: 'https://example.test/projects/church-house');
        [$dependency] = $elements->stopCollectingCacheInfo();

        static::assertContains('element::71', (array) ($dependency->tags ?? []));
    }

    #[Test]
    public function showsAnIndexPageOnceAndNeverInPlaceOfThePage(): void
    {
        $page          = self::page('Church House', url: 'https://example.test/projects/church-house', structureId: 1);
        $page->parents = [self::page('Projects', url: 'https://example.test/projects')];
        $index         = self::page('Projects', url: 'https://example.test/projects');

        static::assertEquals(
            [
                [
                    self::home(),
                    new Crumb('Projects', 'https://example.test/projects'),
                    new Crumb('Church House', 'https://example.test/projects/church-house'),
                ],
                [self::home(), new Crumb('Projects', 'https://example.test/projects')],
            ],
            [
                Crumbs::for(
                    $page,
                    self::home(),
                    url: 'https://example.test/projects/church-house',
                    index: new Crumb('Projects', 'https://example.test/projects'),
                ),
                Crumbs::for(
                    $index,
                    self::home(),
                    url: 'https://example.test/projects',
                    index: new Crumb('All projects', 'https://example.test/projects'),
                ),
            ],
        );
    }
}
