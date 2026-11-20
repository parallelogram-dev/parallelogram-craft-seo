<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\values;

use parallelogram\craftkit\cache\Tag;
use parallelogram\craftkit\testing\RecordingInvalidator;
use parallelogram\seo\test\TestAsset\Fake\InMemorySiteValues;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\SiteValuesEditor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SiteValuesEditor::class)]
#[UsesClass(Defaults::class)]
#[UsesClass(Identity::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(Consent::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(Presence::class)]
#[Group('unit')]
final class SiteValuesEditorTest extends TestCase
{
    #[Test]
    public function purgesTheWholeSiteWhenItsValuesChange(): void
    {
        $invalidator = new RecordingInvalidator();

        (new SiteValuesEditor(new InMemorySiteValues(), $invalidator))->save(3, new SiteValues('IF'));

        static::assertSame([[Tag::site(3)]], $invalidator->calls());
    }

    #[Test]
    public function storesTheValues(): void
    {
        $repository = new InMemorySiteValues();
        $values     = new SiteValues('IF');

        (new SiteValuesEditor($repository, new RecordingInvalidator()))->save(3, $values);

        static::assertSame($values, $repository->forSite(3));
    }
}
