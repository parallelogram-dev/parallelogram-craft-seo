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
use parallelogram\seo\craft\ProfileConfig;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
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
#[CoversClass(ProfileConfig::class)]
#[Group('integration')]
#[Group('craft')]
final class ProfileConfigTest extends TestCase
{
    use UsesCraftAppTrait;

    private static function config(RecordingInvalidator $invalidator): ProfileConfig
    {
        return new ProfileConfig(Craft::$app->getProjectConfig(), $invalidator);
    }

    #[Test]
    public function purgesTheTargetsBeforeAndAfterAChange(): void
    {
        $invalidator = new RecordingInvalidator();
        $before      = ProfileFactory::make(key: new ProfileKey(ProfileTarget::Section, 'a'))->toConfig();
        $after       = ProfileFactory::make(key: new ProfileKey(ProfileTarget::EntryType, 'b'))->toConfig();

        self::config($invalidator)
            ->handleChange(new ConfigEvent(['oldValue' => $before, 'newValue' => $after, 'tokenMatches' => ['uid']]));
        self::config($invalidator)
            ->handleChange(new ConfigEvent(['oldValue' => $after, 'newValue' => $after, 'tokenMatches' => ['uid']]));
        self::config($invalidator)->handleChange(new ConfigEvent(['oldValue' => null, 'newValue' => 'broken']));

        static::assertSame(
            [['p::seo-profile:section:a', 'p::seo-profile:entryType:b'], ['p::seo-profile:entryType:b'], []],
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
            self::config(new RecordingInvalidator())
                ->save(ProfileFactory::make(uid: 'b1f0e5a2-0000-4000-8000-000000000001'));
        } finally {
            Event::off(CraftInvalidator::class, CraftInvalidator::EVENT_INVALIDATE, $handler);
        }

        static::assertContains(['p::seo-profile:entryType:type-1'], $tags);
    }

    #[Test]
    public function registersOneHandlerForEveryKindOfChange(): void
    {
        $projectConfig = $this->createMock(ProjectConfig::class);
        $config        = new ProfileConfig($projectConfig, new RecordingInvalidator());

        foreach (['onAdd', 'onUpdate', 'onRemove'] as $method) {
            $projectConfig->expects($this->once())
                ->method($method)
                ->with('pSeo.profiles.{uid}', $this->isInstanceOf(Closure::class))
                ->willReturnSelf();
        }

        $config->register();
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesListsAndDeletesProfiles(): void
    {
        $config  = self::config(new RecordingInvalidator());
        $profile = ProfileFactory::make(uid: 'b1f0e5a2-0000-4000-8000-000000000002');

        $config->save($profile);
        $saved = $config->all()->byUid($profile->uid);
        $config->delete($profile->uid);

        static::assertEquals([$profile, null], [$saved, $config->all()->byUid($profile->uid)]);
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
