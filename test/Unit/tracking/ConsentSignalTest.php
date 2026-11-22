<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\tracking;

use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\SnippetTemplate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ConsentSignal::class)]
#[UsesClass(SnippetTemplate::class)]
#[Group('unit')]
final class ConsentSignalTest extends TestCase
{
    private const string GRANTED = "(window.pSeoConsent||{}).ad_storage==='granted'";

    #[Test]
    public function holdsTikTokUntilConsentIsGranted(): void
    {
        static::assertSame(
            '<script>' . self::GRANTED . "||ttq.holdConsent();ttq.load('C4ABC');</script>",
            ConsentSignal::TikTok->patch("<script>ttq.load('C4ABC');</script>"),
        );
    }

    #[Test]
    public function listensForConsentUpdatesForEachSignalOnce(): void
    {
        static::assertSame(
            '<script nonce="n1">window.addEventListener(\'p-seo:consent\',function(){var g='
                . self::GRANTED
                . ';'
                . "window.uetq&&window.uetq.push('consent','update',{ad_storage:g?'granted':'denied'});"
                . "window.fbq&&window.fbq('consent',g?'grant':'revoke');"
                . 'window.ttq&&(g?window.ttq.grantConsent():window.ttq.revokeConsent());'
                . '});</script>',
            ConsentSignal::listener([
                ConsentSignal::Uet,
                ConsentSignal::Meta,
                ConsentSignal::Uet,
                ConsentSignal::TikTok,
            ], nonce: 'n1'),
        );
    }

    #[Test]
    public function outputsNoListenerWithoutSignals(): void
    {
        static::assertSame('', ConsentSignal::listener([], nonce: 'n1'));
    }

    #[Test]
    public function revokesMetaUntilConsentIsGranted(): void
    {
        static::assertSame(
            "<script>fbq('consent'," . self::GRANTED . "?'grant':'revoke');fbq('init','123');</script>",
            ConsentSignal::Meta->patch("<script>fbq('init','123');</script>"),
        );
    }

    #[Test]
    public function setsUetsConsentDefaultInItsFirstScript(): void
    {
        static::assertSame(
            '<script nonce="n1">window.uetq=window.uetq||[];window.uetq.push(\'consent\',\'default\',{ad_storage:'
                . self::GRANTED
                . "?'granted':'denied'});uet();</script><script>x();</script>",
            ConsentSignal::Uet->patch('<script nonce="n1">uet();</script><script>x();</script>'),
        );
    }
}
