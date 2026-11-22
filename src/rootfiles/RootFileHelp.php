<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use function preg_match;
use function strtolower;
use function trim;

/**
 * What each crawler file is for and how to write it, shown on its edit page:
 * a one-line summary, the rules of its format, an example and a link to the
 * guide that defines it. Files are told apart by path, since files added in
 * the control panel get generated handles.
 *
 * @api
 */
final readonly class RootFileHelp
{
    private const string VERIFICATION = '/^(google[0-9a-f]+\.html|bingsiteauth\.xml|pinterest-[0-9a-z]+\.html)$/';

    private const array VERIFICATION_HELP = [
        'summary'    => 'Proves to Google, Bing or Pinterest that you own the site.',
        'rules'      => [
            'Paste exactly what the service gave you, and nothing else.',
            'Keep the file after verifying; removing it can undo the verification.',
        ],
        'example'    => 'google-site-verification: google0123456789abcdef.html',
        'guide'      => null,
        'guideLabel' => null,
    ];

    private const array CUSTOM_HELP = [
        'summary'    => 'A file served at this address, exactly as written here.',
        'rules'      => [
            'Write it in the format whatever reads it expects.',
            'Leave it empty to stop serving it on this site.',
        ],
        'example'    => '',
        'guide'      => null,
        'guideLabel' => null,
    ];

    private const array HELP = [
        'robots.txt'                             => [
            'summary'    => 'Tells search engine crawlers which parts of the site they may visit.',
            'rules'      => [
                'User-agent: names a crawler; * means every crawler. The lines below it apply to that crawler.',
                'Disallow: a path it shouldn’t visit, such as /cart/. Disallow: on its own allows everything.',
                'Allow: an exception inside a disallowed path.',
                'Sitemap: the sitemap’s full address. {{ sitemapUrl }} fills it in.',
                'Outside the live site it always blocks every crawler, whatever it says.',
            ],
            'example'    => "User-agent: *\nDisallow: /cpresources/\nDisallow: /search\n\nSitemap: {{ sitemapUrl }}",
            'guide'      => 'https://developers.google.com/search/docs/crawling-indexing/robots/create-robots-txt',
            'guideLabel' => 'Google’s robots.txt guide',
        ],
        'humans.txt'                             => [
            'summary'    => 'Credits the people and tools behind the site, for anyone curious.',
            'rules'      => [
                'Plain text with no fixed format.',
                'Sections usually start with /* TEAM */, /* THANKS */ and /* SITE */.',
                'List each person on their own line, with their role and where to find them.',
            ],
            'example'    => "/* TEAM */\nDesign and build: Parallelogram\nSite: https://parallelogram.com.au\n\n/* SITE */\nLanguage: English\nSoftware: Craft CMS",
            'guide'      => 'https://humanstxt.org/',
            'guideLabel' => 'humanstxt.org',
        ],
        'llms.txt'                               => [
            'summary'    => 'A plain summary of the site for AI tools, written in Markdown.',
            'rules'      => [
                'Start with # and the site’s name, then a line starting with > that sums the site up in a sentence.',
                'Group the most useful pages under ## headings, one per line as - [Page name](address): what it covers.',
                '{% for entry in craft.entries(\'section\', 20) %} … {% endfor %} lists a section’s pages; each has title, url and description.',
            ],
            'example'    => "# {{ siteName }}\n\n> {{ description }}\n\n## Projects\n{% for entry in craft.entries('project', 20) %}\n- [{{ entry.title }}]({{ entry.url }}): {{ entry.description }}\n{% endfor %}",
            'guide'      => 'https://llmstxt.org/',
            'guideLabel' => 'llmstxt.org',
        ],
        '.well-known/security.txt'               => [
            'summary' => 'Tells security researchers how to report a problem with the site.',
            'rules'   => [
                'Contact: required. An email address as mailto:, a phone number as tel:, or a web address.',
                'Expires: required. A date and time within the next year, such as 2027-11-01T00:00:00Z. Update it before then.',
                'Preferred-Languages: optional, such as en.',
                'Policy: optional. The address of a page describing how reports are handled.',
            ],
            'example' => "Contact: mailto:security@example.com\nExpires: 2027-11-01T00:00:00Z\nPreferred-Languages: en",
            'guide'   => 'https://securitytxt.org/',
            'guideLabel' => 'securitytxt.org',
        ],
        'ads.txt'                                => [
            'summary' => 'Lists the companies allowed to sell ad space on the site. Only needed if the site shows ads.',
            'rules'   => [
                'One line per seller: the ad network’s domain, your publisher ID, DIRECT or RESELLER, then the network’s certification ID.',
                'Your ad network gives you these lines; copy them exactly.',
                'Lines starting with # are comments.',
            ],
            'example' => 'google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0',
            'guide'   => 'https://iabtechlab.com/ads-txt/',
            'guideLabel' => 'IAB Tech Lab’s ads.txt guide',
        ],
        'app-ads.txt'                            => [
            'summary'    => 'Lists the companies allowed to sell ads inside your mobile apps.',
            'rules'      => [
                'The same format as ads.txt: the ad network’s domain, your publisher ID, DIRECT or RESELLER, then the certification ID.',
                'The app store listing must point to this site for networks to find it.',
            ],
            'example'    => 'google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0',
            'guide'      => 'https://iabtechlab.com/ads-txt/',
            'guideLabel' => 'IAB Tech Lab’s app-ads.txt guide',
        ],
        '.well-known/assetlinks.json'            => [
            'summary'    => 'Lets your Android app open links to this site directly (Android App Links).',
            'rules'      => [
                'JSON listing your app’s package name and its signing certificate’s SHA-256 fingerprint.',
                'Android Studio’s App Links Assistant or the Play Console generates it; paste it as given.',
            ],
            'example'    => "[{\n  \"relation\": [\"delegate_permission/common.handle_all_urls\"],\n  \"target\": {\n    \"namespace\": \"android_app\",\n    \"package_name\": \"com.example.app\",\n    \"sha256_cert_fingerprints\": [\"AB:CD:…\"]\n  }\n}]",
            'guide'      => 'https://developer.android.com/training/app-links/verify-android-applinks',
            'guideLabel' => 'Android’s App Links guide',
        ],
        '.well-known/apple-app-site-association' => [
            'summary'    => 'Lets your iPhone and iPad app open links to this site directly (Universal Links).',
            'rules'      => [
                'JSON naming your app by team ID and bundle ID, and the paths it should open.',
                'Your app’s developer provides it; paste it as given.',
            ],
            'example'    => "{\n  \"applinks\": {\n    \"details\": [{ \"appIDs\": [\"TEAMID.com.example.app\"], \"components\": [{ \"/\": \"/projects/*\" }] }]\n  }\n}",
            'guide'      => 'https://developer.apple.com/documentation/xcode/supporting-associated-domains',
            'guideLabel' => 'Apple’s associated domains guide',
        ],
    ];

    /**
     * @param list<string> $rules
     */
    public function __construct(
        public string $summary,
        public array $rules,
        public string $example,
        public ?string $guide,
        public ?string $guideLabel,
    ) {}

    public static function for(string $path): self
    {
        $path = strtolower(trim($path, characters: '/'));
        $help =
            self::HELP[$path]
            ?? (1 === preg_match(self::VERIFICATION, $path) ? self::VERIFICATION_HELP : self::CUSTOM_HELP);

        return new self($help['summary'], $help['rules'], $help['example'], $help['guide'], $help['guideLabel']);
    }
}
