<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use parallelogram\seo\tracking\TrackerTypes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_map;
use function count;

/**
 * @internal
 */
#[CoversClass(TrackerTypes::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(Provider::class)]
#[UsesClass(TrackerGroup::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[Group('unit')]
final class TrackerTypesTest extends TestCase
{
    private static function type(string $name, string $label): TrackerType
    {
        return new TrackerType($name, new TrackerInfo($label, TrackerGroup::Analytics), new TrackerRules('\d+'));
    }

    #[Test]
    public function addsRegisteredTypesAfterTheBuiltInOnes(): void
    {
        $types = TrackerTypes::builtIn()->with([self::type('acme', label: 'Acme')]);

        static::assertSame(
            [count(Provider::cases()) + 1, 'acme', 'Acme'],
            [
                count($types->all()),
                $types->all()[count(Provider::cases())]->name ?? null,
                $types->get('acme')?->info->label,
            ],
        );
    }

    #[Test]
    public function describesEveryTypeForTheControlPanel(): void
    {
        static::assertSame(
            array_map(static fn(Provider $provider): string => $provider->value, Provider::cases()),
            array_column(TrackerTypes::builtIn()->toClient(), 'name'),
        );
    }

    #[Test]
    public function knowsNothingOfATypeNoOneRegistered(): void
    {
        static::assertNull(TrackerTypes::builtIn()->get('myspace'));
    }

    #[Test]
    public function letsARegisteredTypeReplaceOneOfTheSameName(): void
    {
        $types = TrackerTypes::builtIn()->with([self::type('ga4', label: 'My GA4')]);

        static::assertSame(
            [count(Provider::cases()), 'My GA4', 'ga4'],
            [count($types->all()), $types->get('ga4')?->info->label, $types->all()[0]->name ?? null],
        );
    }
}
