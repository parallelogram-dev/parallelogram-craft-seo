<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\SnippetTemplate;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(TrackerType::class)]
#[CoversClass(TrackerInfo::class)]
#[CoversClass(TrackerRules::class)]
#[CoversClass(TrackerSnippets::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(SnippetTemplate::class)]
#[UsesClass(TrackerGroup::class)]
#[Group('unit')]
final class TrackerTypeTest extends TestCase
{
    private static function acme(): TrackerType
    {
        return new TrackerType(
            'acme',
            new TrackerInfo(
                'Acme Analytics',
                TrackerGroup::Behaviour,
                'AC-1234',
                'In Acme, open Settings.',
                'https://acme.test/help',
            ),
            new TrackerRules('AC-\d{4}', ['acme\((AC-\d{4})\)'], 'marketing', ConsentSignal::Meta, [
                'AC-' => 'id',
                ''    => 'code',
            ]),
            new TrackerSnippets(['AC-' => '<script__NONCE__>acme("__ID__")</script>', '' => '<b>__ID__</b>']),
        );
    }

    #[Test]
    public function describesItselfForTheControlPanel(): void
    {
        static::assertSame(
            [
                'name'        => 'acme',
                'label'       => 'Acme Analytics',
                'group'       => 'behaviour',
                'groupLabel'  => 'Behaviour',
                'placeholder' => 'AC-1234',
                'where'       => 'In Acme, open Settings.',
                'helpUrl'     => 'https://acme.test/help',
                'pattern'     => 'AC-\d{4}',
                'extract'     => ['acme\((AC-\d{4})\)'],
                'category'    => 'marketing',
                'signal'      => true,
            ],
            self::acme()->toClient(),
        );
    }

    #[Test]
    public function fallsBackToAnIdKeyAndNoSnippetsWhenItHasNone(): void
    {
        $type = new TrackerType(
            'bare',
            new TrackerInfo('Bare', TrackerGroup::Analytics),
            new TrackerRules('\d+'),
        );

        static::assertSame(['id', '', false], [
            $type->idKey('123'),
            $type->headSnippet('123', nonce: 'n1'),
            $type->toClient()['signal'],
        ]);
    }

    #[Test]
    public function ignoresASnippetMatchThatIsNotAValidId(): void
    {
        $type = new TrackerType(
            'loose',
            new TrackerInfo('Loose', TrackerGroup::Analytics),
            new TrackerRules('\d{4}', ['id=(\w+)', 'num=(\d+)']),
        );

        static::assertSame([null, '1234'], [
            $type->extractId('id=abcd'),
            $type->extractId('id=abcd num=1234'),
        ]);
    }

    #[Test]
    public function picksTheSnippetAndKeyForTheIdsPrefix(): void
    {
        $type = self::acme();

        static::assertSame(
            ['<script nonce="n1">acme("AC-1234")</script>', '<b>XX-1234</b>', 'id', 'code'],
            [
                $type->headSnippet('AC-1234', nonce: 'n1'),
                $type->headSnippet('XX-1234', nonce: 'n1'),
                $type->idKey('AC-1234'),
                $type->idKey('XX-1234'),
            ],
        );
    }

    #[Test]
    public function returnsNullWhenNothingInThePastedTextIsAnId(): void
    {
        static::assertNull(self::acme()->extractId('<script>nothing here</script>'));
    }

    #[Test]
    public function takesATrimmedIdOrOneFromASnippet(): void
    {
        static::assertSame(['AC-1234', 'AC-5678'], [
            self::acme()->extractId('  AC-1234 '),
            self::acme()->extractId('<script>acme(AC-5678)</script>'),
        ]);
    }
}
