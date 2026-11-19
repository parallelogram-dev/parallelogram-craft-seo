<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\console\Request as ConsoleRequest;
use Override;
use parallelogram\seo\craft\Services;
use parallelogram\seo\craft\UrlScope;
use parallelogram\seo\models\Settings;
use parallelogram\seo\test\Trait\MovesRequestHostTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function serialize;
use function str_contains;

/**
 * Cached meta never carries one request's scheme and host into another's:
 * a plain-HTTP loopback request must not fill the cache that HTTPS visitors
 * are served from.
 *
 * @internal
 */
#[CoversClass(UrlScope::class)]
#[Group('integration')]
#[Group('craft')]
final class UrlScopeTest extends TestCase
{
    use MovesRequestHostTrait;
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function differsBetweenHostsAndSchemesButNotBetweenVisits(): void
    {
        self::visit('http://a.test');
        $first = UrlScope::key(1);
        $again = UrlScope::key(1);
        self::visit('https://a.test');
        $secure = UrlScope::key(1);
        self::visit('https://b.test');

        static::assertSame([true, false, false], [
            $first === $again,
            $first === $secure,
            $secure === UrlScope::key(1),
        ]);
    }

    #[Test]
    public function keysConsoleRequestsOnTheBaseUrlAlone(): void
    {
        $console = new ConsoleRequest();
        $secure  = UrlScope::of($console, baseUrl: 'https://if.test/');

        static::assertSame(
            [true, false],
            [
                $secure === UrlScope::of($console, baseUrl: 'https://if.test/'),
                $secure === UrlScope::of($console, baseUrl: 'http://if.test/'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keysUrlsWithoutASiteOnTheRequestAlone(): void
    {
        self::visit('https://b.test');
        $request = Craft::$app->getRequest();

        static::assertSame(
            [UrlScope::of($request, baseUrl: ''), UrlScope::of($request, baseUrl: '')],
            [UrlScope::key(), UrlScope::key(999_999)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function servesEachHostItsOwnCachedMeta(): void
    {
        $page = $this->makePage();
        self::visit('http://a.test');
        Services::seo(new Settings())->resolved($page, siteId: 1);

        self::visit('https://b.test');
        $resolved = Services::seo(new Settings())->resolved($page, siteId: 1);

        static::assertSame(
            ['https://b.test/', false],
            [$resolved->facts->links->crumbs[0]->url ?? null, str_contains(serialize($resolved), 'a.test')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setUpRequestHost();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownRequestHost();
        $this->tearDownCraft();
    }
}
