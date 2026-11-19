<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

/**
 * The bodies built-in root files have until a site saves its own.
 *
 * @api
 */
final class DefaultBodies
{
    public const string HUMANS = <<<'TWIG'
        /* SITE */
        Name: {{ siteName }}
        URL: {{ site.url }}
        Language: {{ site.language }}

        TWIG;

    public const string LLMS = <<<'TWIG'
        # {{ siteName }}
        {% if description %}

        > {{ description }}
        {% endif %}

        TWIG;

    public const string ROBOTS = <<<'TWIG'
        User-agent: *
        Disallow: /cpresources/
        Disallow: /vendor/
        Disallow: /.env
        Disallow: /cache/

        Sitemap: {{ sitemapUrl }}

        TWIG;
}
