<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function implode;
use function str_starts_with;

/**
 * Each vendor's own snippet, for sites that don't load trackers with
 * ParallelogramJS. They load the same scripts as the ParallelogramJS
 * adapters, straight away rather than after the first interaction.
 *
 * When consent is required, {@see ConsentGate} holds them instead.
 *
 * Ids are only substituted after {@see Provider::isValidId()} has passed, so
 * they hold nothing but letters, digits, dots, dashes and underscores.
 *
 * @internal
 */
final class VendorSnippets
{
    /**
     * Snippets for the document body: what each vendor shows browsers without
     * JavaScript.
     */
    private const array BODY = [
        'gtm'              => '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=__ID__" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>',
        'meta-pixel'       => '<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=__ID__&amp;ev=PageView&amp;noscript=1"></noscript>',
        'pinterest-tag'    => '<noscript><img height="1" width="1" style="display:none" alt="" src="https://ct.pinterest.com/v3/?event=init&amp;tid=__ID__&amp;noscript=1"></noscript>',
        'linkedin-insight' => '<noscript><img height="1" width="1" style="display:none" alt="" src="https://px.ads.linkedin.com/collect/?pid=__ID__&amp;fmt=gif"></noscript>',
    ];

    /**
     * Snippets for the document head, except GA4 and Google Ads, which share
     * one gtag.js loader ({@see GoogleTagSnippet}).
     */
    private const array HEAD = [
        'gtm'              => "<script__NONCE__>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;var n=d.querySelector('[nonce]');n&&j.setAttribute('nonce',n.nonce||n.getAttribute('nonce'));f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','__ID__');</script>",
        'meta-pixel'       => "<script__NONCE__>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','__ID__');fbq('track','PageView');</script>",
        'tiktok-pixel'     => "<script__NONCE__>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=['page','track','identify','instances','debug','on','off','once','ready','alias','group','enableCookie','disableCookie','holdConsent','revokeConsent','grantConsent'],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r='https://analytics.tiktok.com/i18n/pixel/events.js';ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement('script');n.type='text/javascript',n.async=!0,n.src=r+'?sdkid='+e+'&lib='+t;e=document.getElementsByTagName('script')[0];e.parentNode.insertBefore(n,e)};ttq.load('__ID__');ttq.page();}(window,document,'ttq');</script>",
        'pinterest-tag'    => "<script__NONCE__>!function(e){if(!window.pintrk){window.pintrk=function(){window.pintrk.queue.push(Array.prototype.slice.call(arguments))};var n=window.pintrk;n.queue=[],n.version='3.0';var t=document.createElement('script');t.async=!0,t.src=e;var r=document.getElementsByTagName('script')[0];r.parentNode.insertBefore(t,r)}}('https://s.pinimg.com/ct/core.js');pintrk('load','__ID__');pintrk('page');</script>",
        'linkedin-insight' => "<script__NONCE__>window._linkedin_partner_id='__ID__';window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(window._linkedin_partner_id);(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}var s=document.getElementsByTagName('script')[0];var b=document.createElement('script');b.type='text/javascript';b.async=true;b.src='https://snap.licdn.com/li.lms-analytics/insight.min.js';s.parentNode.insertBefore(b,s);})(window.lintrk);</script>",
        'bing-uet'         => "<script__NONCE__>(function(w,d,t,r,u){var f,n,i;w[u]=w[u]||[],f=function(){var o={ti:'__ID__',enableAutoSpaTracking:true};o.q=w[u],w[u]=new UET(o),w[u].push('pageLoad')},n=d.createElement(t),n.src=r,n.async=1,n.onload=n.onreadystatechange=function(){var s=this.readyState;s&&s!=='loaded'&&s!=='complete'||(f(),n.onload=n.onreadystatechange=null)},i=d.getElementsByTagName(t)[0],i.parentNode.insertBefore(n,i)})(window,document,'script','https://bat.bing.com/bat.js','uetq');</script>",
        'hubspot'          => '<script__NONCE__ id="hs-script-loader" async defer src="https://js.hs-scripts.com/__ID__.js"></script>',
        'hotjar'           => "<script__NONCE__>(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:__ID__,hjsv:6};a=o.getElementsByTagName('head')[0];r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r);})(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');</script>",
        'clarity'          => "<script__NONCE__>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','__ID__');</script>",
        'fathom' => '<script__NONCE__ src="https://cdn.usefathom.com/script.js" data-site="__ID__" defer></script>',
    ];

    /**
     * Plausible's site script (`pa-…` ids) and its older shared script
     * (domain ids).
     */
    private const string PLAUSIBLE_DOMAIN = '<script__NONCE__ defer data-domain="__ID__" src="https://plausible.io/js/script.js"></script>';

    private const string PLAUSIBLE_SCRIPT = '<script__NONCE__ async src="https://plausible.io/js/__ID__.js"></script><script__NONCE__>window.plausible=window.plausible||function(){(plausible.q=plausible.q||[]).push(arguments)},plausible.init=plausible.init||function(i){plausible.o=i||{}};plausible.init()</script>';

    /**
     * The body snippets for the given trackers.
     *
     * @param list<Tracker> $trackers
     */
    public static function body(array $trackers): string
    {
        $html = [];

        foreach ($trackers as $tracker) {
            $snippet = self::BODY[$tracker->provider->value] ?? '';

            if ('' === $snippet) {
                continue;
            }

            $html[] = SnippetTemplate::fill($snippet, $tracker->id, nonce: '');
        }

        return implode("\n", $html);
    }

    /**
     * The head snippets for the given trackers, with the gtag.js loader
     * first.
     *
     * @param list<Tracker> $trackers
     */
    public static function head(array $trackers, string $nonce): string
    {
        $google = [];
        $html   = [];

        foreach ($trackers as $tracker) {
            if (GoogleTagSnippet::handles($tracker)) {
                $google[] = $tracker;

                continue;
            }

            $html[] = self::headSnippet($tracker, $nonce);
        }

        $gtag = GoogleTagSnippet::render($google, $nonce);

        return implode("\n", '' === $gtag ? $html : [$gtag, ...$html]);
    }

    /**
     * A tracker's head snippet with its id filled in.
     */
    public static function headSnippet(Tracker $tracker, string $nonce): string
    {
        return SnippetTemplate::fill(self::template($tracker), $tracker->id, $nonce);
    }

    private static function template(Tracker $tracker): string
    {
        if (Provider::Plausible === $tracker->provider) {
            return str_starts_with($tracker->id, 'pa-') ? self::PLAUSIBLE_SCRIPT : self::PLAUSIBLE_DOMAIN;
        }

        return self::HEAD[$tracker->provider->value] ?? '';
    }
}
