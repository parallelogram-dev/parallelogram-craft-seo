<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Factory;

use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\OpenGraph;
use parallelogram\seo\meta\Share;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\schema\GraphSite;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;

/**
 * Builds the inputs of a JSON-LD graph for tests: the IF Architecture site
 * at https://example.test/ and its Church House project page.
 *
 * @internal
 */
final class GraphFactory
{
    public const string PAGE = 'https://example.test/projects/church-house';

    public const string SITE = 'https://example.test/';

    /**
     * The trail from the home page to the Church House page.
     *
     * @return list<Crumb>
     */
    public static function crumbs(): array
    {
        return [
            new Crumb('IF Architecture', self::SITE),
            new Crumb('Projects', 'https://example.test/projects'),
            new Crumb('Church House', self::PAGE),
        ];
    }

    /**
     * The Church House page's meta.
     *
     * @param list<Crumb>|null $crumbs Null for {@see crumbs()}.
     */
    public static function meta(?string $url = self::PAGE, ?array $crumbs = null): Meta
    {
        return new Meta(
            'Church House | IF Architecture',
            'A church, now a home.',
            'index, follow',
            new Links($url, [], $crumbs ?? self::crumbs()),
            new OpenGraph('website', 'IF Architecture', 'en_AU', new Share(
                'Church House',
                'A church, now a home.',
                new SocialImage('https://example.test/church.jpg', 1200, 630, 'The church'),
            )),
        );
    }

    /**
     * The site with a full identity: a type, logo, profile and search.
     */
    public static function site(): GraphSite
    {
        return new GraphSite(
            self::SITE,
            'IF Architecture',
            'en-AU',
            new Identity(
                'ProfessionalService',
                presence: new Presence(
                    [new SocialProfile(SocialNetwork::Instagram, 'https://www.instagram.com/ifarchitecture')],
                    'https://example.test/search?q={search_term_string}',
                ),
            ),
            new SocialImage('https://example.test/logo.png', 400, 120, 'IF Architecture'),
        );
    }
}
