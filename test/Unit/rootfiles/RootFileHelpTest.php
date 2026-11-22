<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\rootfiles;

use parallelogram\seo\rootfiles\RootFileHelp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_contains;

/**
 * @internal
 */
#[CoversClass(RootFileHelp::class)]
#[Group('unit')]
final class RootFileHelpTest extends TestCase
{
    /**
     * @return array<string, list{string, string, bool}>
     */
    public static function provideFiles(): array
    {
        return [
            'robots.txt'             => ['robots.txt', 'Tells search engine crawlers', true],
            'humans.txt'             => ['/humans.txt', 'Credits the people', true],
            'llms.txt'               => ['llms.txt', 'A plain summary of the site for AI tools', true],
            'security.txt'           => ['.well-known/security.txt', 'how to report a problem', true],
            'ads.txt'                => ['ads.txt', 'sell ad space', true],
            'app-ads.txt'            => ['APP-ADS.TXT', 'inside your mobile apps', true],
            'Android app links'      => ['.well-known/assetlinks.json', 'Android app', true],
            'Apple app links'        => ['.well-known/apple-app-site-association', 'iPhone and iPad', true],
            'Google verification'    => ['google0123456789abcdef.html', 'you own the site', false],
            'Bing verification'      => ['BingSiteAuth.xml', 'you own the site', false],
            'Pinterest verification' => ['pinterest-0a1b2.html', 'you own the site', false],
            'anything else'          => ['notes/readme.txt', 'exactly as written here', false],
        ];
    }

    #[Test]
    #[DataProvider('provideFiles')]
    public function explainsEachFileByItsPath(string $path, string $summary, bool $hasGuide): void
    {
        $help = RootFileHelp::for($path);

        static::assertSame(
            [true, true, $hasGuide],
            [str_contains($help->summary, $summary), [] !== $help->rules, null !== $help->guide],
        );
    }
}
