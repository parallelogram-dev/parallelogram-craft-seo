<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\FieldKinds;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FieldKinds::class)]
#[Group('unit')]
final class FieldKindsTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideClasses(): array
    {
        return [
            'plain text'          => ['craft\\fields\\PlainText', FieldKinds::TEXT],
            'Redactor rich text'  => ['craft\\redactor\\Field', FieldKinds::TEXT],
            'CKEditor rich text'  => ['craft\\ckeditor\\Ckeditor', FieldKinds::TEXT],
            'assets'              => ['craft\\fields\\Assets', FieldKinds::ASSET],
            'entries'             => ['craft\\fields\\Entries', FieldKinds::RELATION],
            'number'              => ['craft\\fields\\Number', FieldKinds::NUMBER],
            'date'                => ['craft\\fields\\Date', FieldKinds::DATE],
            'a class without one' => ['Matrix', FieldKinds::OTHER],
            'an unknown field'    => ['vendor\\fields\\Colour', FieldKinds::OTHER],
        ];
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function provideSlots(): array
    {
        return [
            'text for a title'         => ['title', FieldKinds::TEXT, true],
            'a date for a description' => ['description', FieldKinds::DATE, true],
            'a number for a title'     => ['title', FieldKinds::NUMBER, true],
            'an image for a title'     => ['title', FieldKinds::ASSET, false],
            'an image for the image'   => ['image', FieldKinds::ASSET, true],
            'text for the image'       => ['image', FieldKinds::TEXT, false],
            'anything for schema'      => ['schema', FieldKinds::OTHER, true],
            'a relation for a title'   => ['title', FieldKinds::RELATION, false],
        ];
    }

    #[Test]
    #[DataProvider('provideClasses')]
    public function namesTheKindOfValueAFieldHolds(string $class, string $kind): void
    {
        static::assertSame($kind, FieldKinds::of($class));
    }

    #[Test]
    #[DataProvider('provideSlots')]
    public function saysWhichKindsSuitWhichList(string $slot, string $kind, bool $suits): void
    {
        static::assertSame($suits, FieldKinds::suits($slot, $kind));
    }
}
