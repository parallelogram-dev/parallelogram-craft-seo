<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function implode;
use function preg_replace;
use function str_replace;

/**
 * Vendors whose own consent controls a site can use instead of holding
 * their snippet back, for sites without ParallelogramJS: Microsoft UET's
 * consent mode, Meta's `fbq('consent', …)` and TikTok's held consent. Their
 * scripts load straight away but set no advertising cookies and send
 * nothing personal until `ad_storage` is granted.
 *
 * Each snippet reads the consent given so far from `window.pSeoConsent`,
 * which {@see TrackingRenderer::consent()} keeps up to date, and
 * {@see listener()} passes later changes on.
 *
 * @api
 */
enum ConsentSignal: string
{
    case Uet    = 'uet';
    case Meta   = 'meta';
    case TikTok = 'tiktok';

    private const string GRANTED = "(window.pSeoConsent||{}).ad_storage==='granted'";

    /**
     * One script that passes each `p-seo:consent` event on to the given
     * vendors, or nothing without any.
     *
     * @param list<self> $signals
     */
    public static function listener(array $signals, string $nonce): string
    {
        $calls = [];

        foreach ($signals as $signal) {
            $calls[$signal->value] = $signal->update();
        }

        return [] === $calls
            ? ''
            : SnippetTemplate::fill(
                "<script__NONCE__>window.addEventListener('p-seo:consent',function(){var g="
                    . self::GRANTED
                    . ';'
                    . implode('', $calls)
                    . '});</script>',
                id: '',
                nonce: $nonce,
            );
    }

    /**
     * The vendor's snippet, set up to start without consent unless it has
     * already been given.
     */
    public function patch(string $snippet): string
    {
        return match ($this) {
            self::Uet  => (string) preg_replace(
                '/(<script[^>]*>)/',
                "$1window.uetq=window.uetq||[];window.uetq.push('consent','default',{ad_storage:"
                    . self::GRANTED
                    . "?'granted':'denied'});",
                $snippet,
                limit: 1,
            ),
            self::Meta => str_replace(
                "fbq('init',",
                "fbq('consent'," . self::GRANTED . "?'grant':'revoke');fbq('init',",
                $snippet,
            ),
            default    => str_replace('ttq.load(', self::GRANTED . '||ttq.holdConsent();ttq.load(', $snippet),
        };
    }

    private function update(): string
    {
        return match ($this) {
            self::Uet  => "window.uetq&&window.uetq.push('consent','update',{ad_storage:g?'granted':'denied'});",
            self::Meta => "window.fbq&&window.fbq('consent',g?'grant':'revoke');",
            default    => 'window.ttq&&g&&window.ttq.grantConsent();',
        };
    }
}
