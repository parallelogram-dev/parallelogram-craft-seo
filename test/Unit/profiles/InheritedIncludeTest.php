<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\InheritedInclude;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(InheritedInclude::class)]
#[Group('unit')]
final class InheritedIncludeTest extends TestCase
{
    /**
     * @return array<string, array{InheritedInclude, string}>
     */
    public static function provideLabels(): array
    {
        return [
            'yes'    => [InheritedInclude::Yes, 'Yes (Inherited)'],
            'no'     => [InheritedInclude::No, 'No (Inherited)'],
            'varies' => [InheritedInclude::Varies, 'Varies by entry type (Inherited)'],
        ];
    }

    /**
     * @return array<string, array{list<bool|null>, InheritedInclude}>
     */
    public static function provideRules(): array
    {
        return [
            'no rules'          => [[], InheritedInclude::Yes],
            'all unset'         => [[null, null], InheritedInclude::Yes],
            'all included'      => [[true, null], InheritedInclude::Yes],
            'all left out'      => [[false, false], InheritedInclude::No],
            'some left out'     => [[false, true], InheritedInclude::Varies],
            'left out or unset' => [[false, null], InheritedInclude::Varies],
        ];
    }

    #[Test]
    #[DataProvider('provideLabels')]
    public function labelsTheStateAsInherited(InheritedInclude $state, string $expected): void
    {
        static::assertSame($expected, $state->label());
    }

    /**
     * @param list<bool|null> $rules
     */
    #[Test]
    #[DataProvider('provideRules')]
    public function resolvesTheRulesItInheritsFrom(array $rules, InheritedInclude $expected): void
    {
        static::assertSame($expected, InheritedInclude::resolve($rules));
    }
}
