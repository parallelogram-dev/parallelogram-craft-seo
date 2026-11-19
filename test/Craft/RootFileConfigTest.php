<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Closure;
use Craft;
use craft\events\ConfigEvent;
use craft\services\ProjectConfig;
use Override;
use parallelogram\craftkit\craft\CraftInvalidator;
use parallelogram\craftkit\craft\TagsInvalidatedEvent;
use parallelogram\craftkit\testing\RecordingInvalidator;
use parallelogram\seo\craft\RootFileConfig;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;

/**
 * @internal
 */
#[CoversClass(RootFileConfig::class)]
#[CoversClass(RootFileServices::class)]
#[Group('integration')]
#[Group('craft')]
final class RootFileConfigTest extends TestCase
{
    use UsesCraftAppTrait;

    private static function config(RecordingInvalidator $invalidator): RootFileConfig
    {
        return new RootFileConfig(Craft::$app->getProjectConfig(), $invalidator);
    }

    #[Test]
    public function listensForEachEntryBeingAddedChangedOrRemoved(): void
    {
        $projectConfig = $this->createMock(ProjectConfig::class);

        foreach (['onAdd', 'onUpdate', 'onRemove'] as $method) {
            $projectConfig->expects($this->once())
                ->method($method)
                ->with('pSeo.rootFiles.{uid}', $this->isInstanceOf(Closure::class))
                ->willReturnSelf();
        }

        (new RootFileConfig($projectConfig, new RecordingInvalidator()))->register();
    }

    #[Test]
    public function purgesTheFileBeforeAndAfterAChange(): void
    {
        $invalidator = new RecordingInvalidator();
        $before      = ['handle' => 'appAds', 'path' => 'app-ads.txt'];
        $after       = ['handle' => 'adsAlias', 'path' => 'app-ads.txt'];

        self::config($invalidator)->handleChange(new ConfigEvent(['oldValue' => $before, 'newValue' => $after]));
        self::config($invalidator)->handleChange(new ConfigEvent(['oldValue' => $after, 'newValue' => $after]));
        self::config($invalidator)->handleChange(new ConfigEvent(['oldValue' => null, 'newValue' => 'broken']));

        static::assertSame(
            [['p::seo-root-file:appAds', 'p::seo-root-file:adsAlias'], ['p::seo-root-file:adsAlias'], []],
            $invalidator->calls(),
        );
    }

    /**
     * The plugin registers the handler when it starts.
     *
     * @throws Throwable
     */
    #[Test]
    public function purgesWhenProjectConfigChanges(): void
    {
        $tags    = [];
        $handler = static function (TagsInvalidatedEvent $event) use (&$tags): void {
            $tags[] = $event->tags;
        };

        Event::on(CraftInvalidator::class, CraftInvalidator::EVENT_INVALIDATE, $handler);

        try {
            RootFileServices::config()->save(new RootFile('appAds', path: 'app-ads.txt'));
        } finally {
            Event::off(CraftInvalidator::class, CraftInvalidator::EVENT_INVALIDATE, $handler);
        }

        static::assertContains(['p::seo-root-file:appAds'], $tags);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesAndRemovesFilesInProjectConfig(): void
    {
        $config = RootFileServices::config();
        $config->save(new RootFile('robots', path: 'robots.txt', environments: ['production']));
        $config->save(new RootFile('appAds', path: 'app-ads.txt'));
        $saved = [$config->all()->byHandle('robots')?->environments, $config->all()->byPath('app-ads.txt')?->handle];
        $config->delete('robots');
        $config->delete('appAds');
        $config->delete('neverSaved');

        static::assertSame(
            [[['production'], 'appAds'], [['*'], null]],
            [$saved, [$config->all()->byHandle('robots')?->environments, $config->all()->byPath('app-ads.txt')]],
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
}
