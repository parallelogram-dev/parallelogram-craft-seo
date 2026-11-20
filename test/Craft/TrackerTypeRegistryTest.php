<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\craft\TrackerTypeRegistry;
use parallelogram\seo\events\RegisterTrackerTypesEvent;
use parallelogram\seo\Plugin;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerType;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;

use function count;

/**
 * @internal
 */
#[CoversClass(TrackerTypeRegistry::class)]
#[CoversClass(RegisterTrackerTypesEvent::class)]
#[Group('integration')]
#[Group('craft')]
final class TrackerTypeRegistryTest extends TestCase
{
    use UsesCraftAppTrait;

    public static function register(RegisterTrackerTypesEvent $event): void
    {
        $event->types[] = new TrackerType(
            'acme',
            new TrackerInfo('Acme', TrackerGroup::Analytics),
            new TrackerRules('\d+'),
        );
    }

    private static function plugin(): Plugin
    {
        $plugin = Plugin::getInstance();

        return $plugin instanceof Plugin ? $plugin : Assert::fail('The plugin is installed.');
    }

    #[Test]
    public function addsTypesModulesRegisterAfterTheBuiltInOnes(): void
    {
        Event::on(Plugin::class, Plugin::EVENT_REGISTER_TRACKER_TYPES, [self::class, 'register']);

        $types = TrackerTypeRegistry::from(self::plugin());

        static::assertSame(
            [count(Provider::cases()) + 1, 'Acme'],
            [count($types->all()), $types->get('acme')?->info->label],
        );
    }

    #[Test]
    public function offersTheBuiltInTypesWithoutModules(): void
    {
        static::assertCount(count(Provider::cases()), TrackerTypeRegistry::from(self::plugin())->all());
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
        Event::off(Plugin::class, Plugin::EVENT_REGISTER_TRACKER_TYPES, [self::class, 'register']);
        $this->tearDownCraft();
    }
}
