<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Override;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(DbRootFileBodies::class)]
#[Group('integration')]
#[Group('craft')]
final class DbRootFileBodiesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsNothingUntilASiteSavesABody(): void
    {
        static::assertNull((new DbRootFileBodies())->find(1, handle: 'ads'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function forgetsABodyOnReset(): void
    {
        $bodies = new DbRootFileBodies();
        $bodies->save(1, handle: 'ads', body: 'x');
        $bodies->reset(1, handle: 'ads');

        static::assertSame([], $bodies->forSite(1));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsOneBodyPerSiteAndFileEmptyOnesIncluded(): void
    {
        $bodies = new DbRootFileBodies();
        $bodies->save(1, handle: 'ads', body: 'first');
        $bodies->save(1, handle: 'ads', body: 'second');
        $bodies->save(1, handle: 'security', body: '');

        static::assertSame(
            [['ads' => 'second', 'security' => ''], 'second', ''],
            [$bodies->forSite(1), $bodies->find(1, handle: 'ads'), $bodies->find(1, handle: 'security')],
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
