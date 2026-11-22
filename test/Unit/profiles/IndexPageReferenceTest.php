<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\profiles;

use parallelogram\seo\profiles\IndexPageReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(IndexPageReference::class)]
#[Group('unit')]
final class IndexPageReferenceTest extends TestCase
{
    private const string UID = '7b9a4cbe-3b90-404f-ad64-4640b9a00604';

    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideAddresses(): array
    {
        return [
            'root-relative'     => ['/projects', true],
            'absolute https'    => ['https://example.com/projects', true],
            'absolute http'     => ['HTTP://example.com', true],
            'site-relative uri' => ['projects', false],
            'link reference'    => ['{entry:' . self::UID . ':url}', false],
        ];
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function provideReferences(): array
    {
        return [
            'entry link by uid'       => ['{entry:' . self::UID . ':url}', IndexPageReference::UID, self::UID],
            'category link with site' => ['{category:' . self::UID . '@2:url}', IndexPageReference::UID, self::UID],
            'upper-case uid'          => [
                '{entry:7B9A4CBE-3B90-404F-AD64-4640B9A00604:url}',
                IndexPageReference::UID,
                self::UID,
            ],
            'entry link by id'        => ['{entry:12@1:url}', IndexPageReference::ID, '12'],
            'bare uid'                => [self::UID, IndexPageReference::UID, self::UID],
            'site-relative uri'       => ['projects/', IndexPageReference::URI, 'projects'],
            'root-relative address'   => ['/projects/residential/', IndexPageReference::URI, 'projects/residential'],
            'absolute address'        => ['https://example.com/projects?x=1', IndexPageReference::URI, 'projects'],
            'absolute home'           => ['https://example.com', IndexPageReference::URI, ''],
        ];
    }

    #[Test]
    #[DataProvider('provideReferences')]
    public function readsEachStoredShape(string $reference, string $kind, string $value): void
    {
        $parsed = IndexPageReference::parse($reference);

        static::assertSame([$kind, $value], [$parsed?->kind, $parsed?->value]);
    }

    #[Test]
    public function readsNothingFromABlankReference(): void
    {
        static::assertNull(IndexPageReference::parse("  \n"));
    }

    #[Test]
    #[DataProvider('provideAddresses')]
    public function tellsAddressesFromElements(string $reference, bool $address): void
    {
        static::assertSame($address, IndexPageReference::isAddress($reference));
    }
}
