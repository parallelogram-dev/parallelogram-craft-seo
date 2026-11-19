<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use Override;
use parallelogram\seo\controllers\RootFilesController;
use parallelogram\seo\craft\RootFileRoutes;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\Plugin;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UrlRule;

use function array_key_first;
use function preg_match;

/**
 * Serving root files on the front end, through the plugin's real wiring.
 *
 * @internal
 */
#[CoversClass(RootFilesController::class)]
#[CoversClass(RootFileRoutes::class)]
#[CoversClass(Plugin::class)]
#[Group('integration')]
#[Group('craft')]
final class RootFilesControllerTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @return array<array-key, mixed>
     */
    private static function rules(): array
    {
        $event = new RegisterUrlRulesEvent();
        (new RootFileRoutes(RootFileServices::config(...)))->rules($event);

        return $event->rules;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsNoFileAtAPathNoFileHas(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('No such file.');

        $this->get(path: 'nothing.txt');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsNoFileTheSiteHasNoBodyFor(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->get(path: '.well-known/security.txt');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function registersItsRulesForSiteRequests(): void
    {
        $routes = new RootFileRoutes(RootFileServices::config(...));
        $event  = new RegisterUrlRulesEvent();
        $routes->register();

        try {
            Event::trigger(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, $event);
        } finally {
            Event::off(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, [$routes, 'rules']);
        }

        static::assertSame(RootFileRoutes::ROUTE, $event->rules['<path:robots\.txt>'] ?? null);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function routesEachFilesPathToTheController(): void
    {
        RootFileServices::config()->save(new RootFile('appAds', path: 'app-ads.txt'));

        static::assertSame(
            [
                '<path:robots\.txt>'                 => RootFileRoutes::ROUTE,
                '<path:humans\.txt>'                 => RootFileRoutes::ROUTE,
                '<path:llms\.txt>'                   => RootFileRoutes::ROUTE,
                '<path:\.well\-known/security\.txt>' => RootFileRoutes::ROUTE,
                '<path:ads\.txt>'                    => RootFileRoutes::ROUTE,
                '<path:app\-ads\.txt>'               => RootFileRoutes::ROUTE,
            ],
            self::rules(),
        );
    }

    /**
     * Yii compiles each rule to a pattern that matches only that path.
     */
    #[Test]
    public function routesOnlyTheExactPath(): void
    {
        $rule = new UrlRule(['pattern' => (string) array_key_first(self::rules()), 'route' => RootFileRoutes::ROUTE]);

        static::assertSame(
            [1, 0, 0],
            [
                preg_match($rule->pattern, subject: 'robots.txt'),
                preg_match($rule->pattern, subject: 'robotsXtxt'),
                preg_match($rule->pattern, subject: 'x/robots.txt'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function servesTextWithItsContentTypeAndCacheLifetime(): void
    {
        $response = $this->get(path: 'robots.txt');

        static::assertSame(
            [RootFile::LOCKED_ROBOTS, 'text/plain; charset=UTF-8', 'public, max-age=3600'],
            [
                $response->data,
                $response->getHeaders()->get('Content-Type'),
                $response->getHeaders()->get('Cache-Control'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->resetResponse();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->resetResponse();
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function get(string $path): Response
    {
        $response = Craft::$app->runAction('p-seo/root-files/serve', ['path' => $path]);

        return $response instanceof Response ? $response : Assert::fail('No response.');
    }

    /**
     * @throws Throwable
     */
    private function resetResponse(): void
    {
        $response = Craft::$app->getResponse();

        if (! $response instanceof Response) {
            return;
        }

        $response->getHeaders()->removeAll();
        $response->format = Response::FORMAT_HTML;
        $response->data   = null;
    }
}
