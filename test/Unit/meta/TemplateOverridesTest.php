<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use InvalidArgumentException;
use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\NoFields;
use parallelogram\seo\meta\NoOverrides;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\meta\Texts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @internal
 */
#[CoversClass(TemplateOverrides::class)]
#[CoversClass(NoOverrides::class)]
#[CoversClass(NoFields::class)]
#[UsesClass(OverrideValues::class)]
#[UsesClass(Texts::class)]
#[UsesClass(Indexing::class)]
#[Group('unit')]
final class TemplateOverridesTest extends TestCase
{
    #[Test]
    public function clearsAValueSetToNothing(): void
    {
        $overrides = new TemplateOverrides();
        $overrides->set('title', value: 'About');
        $overrides->set('title', value: '');
        $overrides->set('image', value: 3);
        $overrides->set('image', value: null);

        static::assertSame([null, null], [$overrides->text('title'), $overrides->image()]);
    }

    #[Test]
    public function keepsImagesAsAssetIdsOrUrls(): void
    {
        $overrides = new TemplateOverrides();
        $overrides->set('image', value: 3);

        static::assertSame([3, null], [$overrides->image(), $overrides->text('image')]);
    }

    #[Test]
    public function overridesNothingWithoutAnSeoField(): void
    {
        static::assertEquals(new OverrideValues(), (new NoOverrides())->overridesFor(new stdClass()));
    }

    #[Test]
    public function readsNothingFromAPageWithoutAnElement(): void
    {
        static::assertSame([null, null], [(new NoFields())->text('title'), (new NoFields())->assetId('hero')]);
    }

    #[Test]
    public function refusesAnIdForText(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("seo.set('title') needs text.");

        (new TemplateOverrides())->set('title', value: 3);
    }

    #[Test]
    public function refusesUnknownKeys(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("seo.set() doesn't know “keywords”.");

        (new TemplateOverrides())->set('keywords', value: 'a, b');
    }

    #[Test]
    public function remembersText(): void
    {
        $overrides = new TemplateOverrides();
        $overrides->set('ogTitle', value: 'Shared');

        static::assertSame('Shared', $overrides->text('ogTitle'));
    }
}
