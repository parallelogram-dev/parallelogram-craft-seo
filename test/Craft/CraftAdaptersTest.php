<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\console\Request as ConsoleRequest;
use craft\models\CategoryGroup;
use craft\models\EntryType;
use craft\models\Section;
use craft\models\Site;
use craft\web\UrlManager;
use parallelogram\seo\craft\MatchedElement;
use parallelogram\seo\craft\PageContexts;
use parallelogram\seo\craft\ProfileTargets;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\models\Settings;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\test\TestAsset\Fake\FieldsElement;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;
use yii\base\InvalidConfigException;
use yii\web\Response;

/**
 * The small adapters between Craft and the plugin: the matched element, the
 * page context, profile targets and settings.
 *
 * @internal
 */
#[CoversClass(MatchedElement::class)]
#[CoversClass(PageContexts::class)]
#[CoversClass(ProfileTargets::class)]
#[CoversClass(Settings::class)]
#[Group('integration')]
#[Group('craft')]
final class CraftAdaptersTest extends TestCase
{
    /**
     * @return array<string, array{int|null, bool}>
     */
    public static function provideResponses(): array
    {
        return [
            'a page'         => [200, false],
            'a redirect'     => [301, false],
            'not found'      => [404, true],
            'a server error' => [500, true],
            'no response'    => [null, false],
        ];
    }

    private static function site(): Site
    {
        return new Site(['language' => 'en-AU', 'baseUrl' => 'https://example.test/']);
    }

    private static function targets(): ProfileTargets
    {
        return new ProfileTargets(
            [new Section(['name' => 'Projects', 'uid' => 's1'])],
            [new EntryType(['name' => 'Project', 'uid' => 't1'])],
            [new CategoryGroup(['name' => 'Topics', 'uid' => 'g1'])],
        );
    }

    #[Test]
    public function decidesWhereIndexingIsAllowed(): void
    {
        $settings                    = new Settings();
        $byVariable                  = new Settings();
        $byVariable->liveEnvironment = '$CRAFT_SITE';

        static::assertSame(
            [true, false, true],
            [$settings->isLive('production'), $settings->isLive('dev'), $byVariable->isLive('default')],
        );
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function describesAConsoleRequestAsTheHomePage(): void
    {
        static::assertEquals(
            new PageContext(new PageRequest('https://example.test/'), 'en-AU', live: true, canonicalParams: ['page']),
            PageContexts::for(new ConsoleRequest(), self::site(), new Settings(), environment: 'production'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function describesTheWebRequest(): void
    {
        $settings                  = new Settings();
        $settings->canonicalParams = 'page, sort';
        $context = PageContexts::for(Craft::$app->getRequest(), self::site(), $settings, environment: 'dev');

        static::assertSame(
            ['http://localhost/', 1, false, ['page', 'sort']],
            [$context->request->url, $context->request->pageNum, $context->live, $context->canonicalParams],
        );
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function findsTheMatchedElement(): void
    {
        $entry   = new FieldsElement();
        $manager = new UrlManager();
        $manager->setMatchedElement($entry);
        $none = new UrlManager();
        $none->setMatchedElement(false);

        static::assertSame([$entry, null, null], [
            MatchedElement::from($manager),
            MatchedElement::from($none),
            MatchedElement::from(new stdClass()),
        ]);
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    #[DataProvider('provideResponses')]
    public function marksPagesWithAnErrorStatusAsErrorPages(?int $status, bool $error): void
    {
        $response = null;

        if (null !== $status) {
            $response = new Response();
            $response->setStatusCode($status);
        }

        static::assertSame(
            $error,
            PageContexts::for(
                new ConsoleRequest(),
                self::site(),
                new Settings(),
                environment: 'production',
                response: $response,
            )->error,
        );
    }

    #[Test]
    public function namesProfileTargets(): void
    {
        $targets = self::targets();

        static::assertSame(
            ['Section: Projects', 'Entry type: Project', 'Category group: Topics', 'Section gone'],
            [
                $targets->name(new ProfileKey(ProfileTarget::Section, 's1')),
                $targets->name(new ProfileKey(ProfileTarget::EntryType, 't1')),
                $targets->name(new ProfileKey(ProfileTarget::CategoryGroup, 'g1')),
                $targets->name(new ProfileKey(ProfileTarget::Section, 'gone')),
            ],
        );
    }

    #[Test]
    public function readsProfileTargetsFromTheForm(): void
    {
        static::assertEquals(
            [new ProfileKey(ProfileTarget::EntryType, 't1'), null, null, null],
            [
                ProfileTargets::key('entryType:t1'),
                ProfileTargets::key('entryType:'),
                ProfileTargets::key('bogus:t1'),
                ProfileTargets::key(''),
            ],
        );
    }

    #[Test]
    public function validatesSettings(): void
    {
        $settings                  = new Settings();
        $settings->liveEnvironment = '';

        static::assertSame([false, true], [$settings->validate(), (new Settings())->validate()]);
    }
}
