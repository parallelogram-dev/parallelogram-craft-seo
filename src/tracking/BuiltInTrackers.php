<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * The trackers Parallelogram SEO knows about: one for each ParallelogramJS
 * DeferTracker adapter (see its `site/guides/trackers.md`), with what
 * editors need to add one, how its ID is checked, its consent category, and
 * the vendor's own snippet.
 *
 * Consent categories: Tag Manager manages consent for its own tags, and
 * Plausible and Fathom set no cookies, so they don't wait. Google's tags
 * follow Consent Mode; Microsoft UET, Meta and TikTok use their own consent
 * controls ({@see ConsentSignal}); the rest are held back until consent.
 *
 * Snippet IDs are only filled in after {@see TrackerType::isValidId()} has
 * passed, so they hold nothing but letters, digits, dots, dashes and
 * underscores.
 *
 * @internal
 */
final class BuiltInTrackers
{
    /**
     * Head snippets by name, then by ID prefix. GA4 and Google Ads share one
     * gtag.js loader ({@see GoogleTagSnippet}), so have none here.
     */
    private const array HEAD = [
        'gtm'              => [
            '' => "<script__NONCE__>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;var n=d.querySelector('[nonce]');n&&j.setAttribute('nonce',n.nonce||n.getAttribute('nonce'));f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','__ID__');</script>",
        ],
        'meta-pixel'       => [
            '' => "<script__NONCE__>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','__ID__');fbq('track','PageView');</script>",
        ],
        'tiktok-pixel'     => [
            '' => "<script__NONCE__>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=['page','track','identify','instances','debug','on','off','once','ready','alias','group','enableCookie','disableCookie','holdConsent','revokeConsent','grantConsent'],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r='https://analytics.tiktok.com/i18n/pixel/events.js';ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement('script');n.type='text/javascript',n.async=!0,n.src=r+'?sdkid='+e+'&lib='+t;e=document.getElementsByTagName('script')[0];e.parentNode.insertBefore(n,e)};ttq.load('__ID__');ttq.page();}(window,document,'ttq');</script>",
        ],
        'pinterest-tag'    => [
            '' => "<script__NONCE__>!function(e){if(!window.pintrk){window.pintrk=function(){window.pintrk.queue.push(Array.prototype.slice.call(arguments))};var n=window.pintrk;n.queue=[],n.version='3.0';var t=document.createElement('script');t.async=!0,t.src=e;var r=document.getElementsByTagName('script')[0];r.parentNode.insertBefore(t,r)}}('https://s.pinimg.com/ct/core.js');pintrk('load','__ID__');pintrk('page');</script>",
        ],
        'linkedin-insight' => [
            '' => "<script__NONCE__>window._linkedin_partner_id='__ID__';window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(window._linkedin_partner_id);(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}var s=document.getElementsByTagName('script')[0];var b=document.createElement('script');b.type='text/javascript';b.async=true;b.src='https://snap.licdn.com/li.lms-analytics/insight.min.js';s.parentNode.insertBefore(b,s);})(window.lintrk);</script>",
        ],
        'bing-uet'         => [
            '' => "<script__NONCE__>(function(w,d,t,r,u){var f,n,i;w[u]=w[u]||[],f=function(){var o={ti:'__ID__',enableAutoSpaTracking:true};o.q=w[u],w[u]=new UET(o),w[u].push('pageLoad')},n=d.createElement(t),n.src=r,n.async=1,n.onload=n.onreadystatechange=function(){var s=this.readyState;s&&s!=='loaded'&&s!=='complete'||(f(),n.onload=n.onreadystatechange=null)},i=d.getElementsByTagName(t)[0],i.parentNode.insertBefore(n,i)})(window,document,'script','https://bat.bing.com/bat.js','uetq');</script>",
        ],
        'hubspot'          => [
            '' => '<script__NONCE__ id="hs-script-loader" async defer src="https://js.hs-scripts.com/__ID__.js"></script>',
        ],
        'hotjar'           => [
            '' => "<script__NONCE__>(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:__ID__,hjsv:6};a=o.getElementsByTagName('head')[0];r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r);})(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');</script>",
        ],
        'clarity'          => [
            '' => "<script__NONCE__>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','__ID__');</script>",
        ],
        'plausible'        => [
            'pa-' => '<script__NONCE__ async src="https://plausible.io/js/__ID__.js"></script><script__NONCE__>window.plausible=window.plausible||function(){(plausible.q=plausible.q||[]).push(arguments)},plausible.init=plausible.init||function(i){plausible.o=i||{}};plausible.init()</script>',
            ''    => '<script__NONCE__ defer data-domain="__ID__" src="https://plausible.io/js/script.js"></script>',
        ],
        'fathom'           => [
            '' => '<script__NONCE__ src="https://cdn.usefathom.com/script.js" data-site="__ID__" defer></script>',
        ],
    ];

    /**
     * What each vendor shows browsers without JavaScript.
     */
    private const array BODY = [
        'gtm'              => '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=__ID__" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>',
        'meta-pixel'       => '<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=__ID__&amp;ev=PageView&amp;noscript=1"></noscript>',
        'pinterest-tag'    => '<noscript><img height="1" width="1" style="display:none" alt="" src="https://ct.pinterest.com/v3/?event=init&amp;tid=__ID__&amp;noscript=1"></noscript>',
        'linkedin-insight' => '<noscript><img height="1" width="1" style="display:none" alt="" src="https://px.ads.linkedin.com/collect/?pid=__ID__&amp;fmt=gif"></noscript>',
    ];

    /**
     * @return list<TrackerType>
     */
    public static function all(): array
    {
        $types = [];

        foreach (Provider::cases() as $provider) {
            $types[] = self::for($provider);
        }

        return $types;
    }

    public static function for(Provider $provider): TrackerType
    {
        $name = $provider->value;
        [$label, $group, $placeholder, $where, $helpUrl] = self::info($provider);
        [$pattern, $extract, $category, $signal, $idKeys] = self::rules($provider);

        return new TrackerType(
            $name,
            new TrackerInfo($label, TrackerGroup::from($group), $placeholder, $where, $helpUrl),
            new TrackerRules(
                $pattern,
                $extract,
                $category,
                null === $signal ? null : ConsentSignal::from($signal),
                $idKeys,
            ),
            new TrackerSnippets(self::HEAD[$name] ?? [], self::BODY[$name] ?? ''),
        );
    }

    /**
     * [label, group, placeholder, where, help URL].
     *
     * @return array{string, string, string, string, string}
     */
    private static function info(Provider $provider): array
    {
        return match ($provider) {
            Provider::Ga4             => [
                'Google Analytics 4',
                'analytics',
                'G-XXXXXXXXXX',
                'In Google Analytics, open Admin, then Data streams, then your website: it’s the Measurement ID.',
                'https://support.google.com/analytics/answer/12270356',
            ],
            Provider::GoogleAds       => [
                'Google Ads',
                'advertising',
                'AW-123456789',
                'In Google Ads, open Tools, then Data manager, then Google tag: it’s the tag ID starting AW-.',
                'https://support.google.com/google-ads/answer/7548399',
            ],
            Provider::Gtm             => [
                'Google Tag Manager',
                'analytics',
                'GTM-XXXXXXX',
                'In Tag Manager, it’s the container ID at the top of the workspace.',
                'https://support.google.com/tagmanager/answer/6103696',
            ],
            Provider::MetaPixel       => [
                'Meta Pixel',
                'advertising',
                '123456789012345',
                'In Meta Events Manager, open Data sources, then your pixel, then Settings: it’s the Pixel ID.',
                'https://www.facebook.com/business/help/952192354843755',
            ],
            Provider::TiktokPixel     => [
                'TikTok Pixel',
                'advertising',
                'C1ABCDEFGHIJ2KLMNOPQ',
                'In TikTok Ads Manager, open Tools, then Events, then your pixel: it’s the Pixel ID.',
                'https://ads.tiktok.com/help/article/get-started-pixel',
            ],
            Provider::PinterestTag    => [
                'Pinterest Tag',
                'advertising',
                '2612345678901',
                'In Pinterest Ads, open Conversions, then Tag manager: it’s the Tag ID.',
                'https://help.pinterest.com/en/business/article/install-the-pinterest-tag',
            ],
            Provider::LinkedinInsight => [
                'LinkedIn Insight Tag',
                'advertising',
                '1234567',
                'In LinkedIn Campaign Manager, open Analyze, then Insight Tag: it’s the Partner ID.',
                'https://www.linkedin.com/help/lms/answer/a417904',
            ],
            Provider::BingUet         => [
                'Microsoft Advertising (UET)',
                'advertising',
                '12345678',
                'In Microsoft Advertising, open Tools, then UET tag: it’s the Tag ID.',
                'https://help.ads.microsoft.com/#apex/ads/en/56682/1',
            ],
            Provider::Hubspot         => [
                'HubSpot',
                'advertising',
                '1234567',
                'In HubSpot, open Settings, then Tracking & analytics, then Tracking code: it’s the number in js.hs-scripts.com/…js.',
                'https://knowledge.hubspot.com/reports/install-the-hubspot-tracking-code',
            ],
            Provider::Hotjar          => [
                'Hotjar',
                'behaviour',
                '1234567',
                'In Hotjar, open Sites & Organizations: it’s the Site ID.',
                'https://help.hotjar.com/hc/en-us/articles/115011639927',
            ],
            Provider::Clarity         => [
                'Microsoft Clarity',
                'behaviour',
                'abcdefghij',
                'In Clarity, open Settings, then Overview: it’s the Project ID.',
                'https://learn.microsoft.com/en-us/clarity/setup-and-installation/clarity-setup',
            ],
            Provider::Plausible       => [
                'Plausible',
                'analytics',
                'example.com or pa-XXXXXXXX',
                'Your site’s domain as you added it to Plausible, or the pa-… ID in its site script.',
                'https://plausible.io/docs/plausible-script',
            ],
            default                   => [
                'Fathom',
                'analytics',
                'ABCDEFGH',
                'In Fathom, open Settings, then Sites, then your site: it’s the Site ID.',
                'https://usefathom.com/docs/script/embed',
            ],
        };
    }

    /**
     * [ID pattern, snippet patterns, consent category, consent signal, DeferTracker keys by prefix].
     *
     * @return array{string, list<string>, string|null, string|null, array<string, string>}
     */
    private static function rules(Provider $provider): array
    {
        return match ($provider) {
            Provider::Ga4             => ['G-[A-Z0-9]{4,20}', ['\b(G-[A-Z0-9]{4,20})\b'], 'analytics', null, []],
            Provider::GoogleAds       => ['AW-\d{6,15}', ['\b(AW-\d{6,15})\b'], 'marketing', null, []],
            Provider::Gtm             => ['GTM-[A-Z0-9]{4,12}', ['\b(GTM-[A-Z0-9]{4,12})\b'], null, null, []],
            Provider::MetaPixel       => [
                '\d{10,20}',
                ["fbq\\(\\s*['\"]init['\"]\\s*,\\s*['\"](\\d{10,20})['\"]", 'facebook\.com/tr\?id=(\d{10,20})'],
                'marketing',
                'meta',
                [],
            ],
            Provider::TiktokPixel     => [
                '[A-Z0-9]{10,30}',
                ["ttq\\.load\\(\\s*['\"]([A-Z0-9]{10,30})['\"]"],
                'marketing',
                'tiktok',
                [],
            ],
            Provider::PinterestTag    => [
                '\d{10,20}',
                ["pintrk\\(\\s*['\"]load['\"]\\s*,\\s*['\"](\\d{10,20})['\"]", 'tid=(\d{10,20})'],
                'marketing',
                null,
                [],
            ],
            Provider::LinkedinInsight => [
                '\d{4,12}',
                ["_linkedin_partner_id\\s*=\\s*['\"](\\d{4,12})['\"]", 'pid=(\d{4,12})'],
                'marketing',
                null,
                [],
            ],
            Provider::BingUet         => ['\d{4,12}', ["\\bti\\s*:\\s*['\"](\\d{4,12})['\"]"], 'marketing', 'uet', []],
            Provider::Hubspot         => ['\d{4,12}', ['hs-scripts\.com/(\d{4,12})\.js'], 'marketing', null, []],
            Provider::Hotjar          => ['\d{4,12}', ['hjid\s*:\s*(\d{4,12})'], 'analytics', null, []],
            Provider::Clarity         => [
                '[a-z0-9]{8,12}',
                [
                    "['\"]clarity['\"]\\s*,\\s*['\"]script['\"]\\s*,\\s*['\"]([a-z0-9]{8,12})['\"]",
                    'clarity\.ms/tag/([a-z0-9]{8,12})',
                ],
                'analytics',
                null,
                [],
            ],
            Provider::Plausible       => [
                'pa-[A-Za-z0-9_-]{4,64}|[a-z0-9-]+(\.[a-z0-9-]+)+',
                ['plausible\.io/js/(pa-[A-Za-z0-9_-]{4,64})\.js', "data-domain=['\"]([a-z0-9.-]+)['\"]"],
                null,
                null,
                ['pa-' => 'scriptId', '' => 'domain'],
            ],
            default                   => [
                '[A-Z0-9]{5,12}',
                ["data-site=['\"]([A-Z0-9]{5,12})['\"]"],
                null,
                null,
                ['' => 'site'],
            ],
        };
    }
}
