<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use parallelogram\craftkit\testing\RecordingInvalidator;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFileEditor;
use parallelogram\seo\test\TestAsset\Fake\InMemoryRootFileBodies;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RootFileEditor::class)]
#[UsesClass(RootFile::class)]
#[Group('unit')]
final class RootFileEditorTest extends TestCase
{
    #[Test]
    public function forgetsABodyAndPurgesThatFileForThatSite(): void
    {
        $bodies      = new InMemoryRootFileBodies([2 => ['llms' => '# IF']]);
        $invalidator = new RecordingInvalidator();

        (new RootFileEditor($bodies, $invalidator))->reset(2, handle: 'llms');

        static::assertSame([null, [['p::seo-root-file:llms:2']]], [
            $bodies->find(2, handle: 'llms'),
            $invalidator->calls(),
        ]);
    }

    #[Test]
    public function savesABodyAndPurgesThatFileForThatSite(): void
    {
        $bodies      = new InMemoryRootFileBodies();
        $invalidator = new RecordingInvalidator();

        (new RootFileEditor($bodies, $invalidator))->save(2, handle: 'ads', body: 'google.com, pub-1, DIRECT');

        static::assertSame(
            ['google.com, pub-1, DIRECT', [['p::seo-root-file:ads:2']]],
            [$bodies->find(2, handle: 'ads'), $invalidator->calls()],
        );
    }
}
