<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\models;

use parallelogram\seo\models\Settings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Settings::class)]
#[Group('unit')]
final class SettingsDefaultsTest extends TestCase
{
    #[Test]
    public function outputsEachTrackersOwnSnippetUnlessASiteOptsIntoParallelogramJs(): void
    {
        static::assertFalse((new Settings())->useParallelogramJs);
    }
}
