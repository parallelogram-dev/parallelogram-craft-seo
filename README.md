# Parallelogram SEO

SEO for Craft CMS: page titles, descriptions, canonical URLs, robots, Open Graph, Twitter cards and hreflang links, resolved from fallback profiles that live in project config and deploy with your code.

> **Status:** 0.1.0 in development. This is phase A: profiles, site values, the resolver and `{{ seo() }}`. The SEO override field, JSON-LD, sitemaps, site-root files and tracking follow. See `craft-optimiser/DECISIONS.md` in the Parallelogram workspace. Not yet listed on the Craft Plugin Store.

## Requirements

- PHP 8.3 or later
- Craft CMS 5.6 or later
- Optional: [Parallelogram Images](https://github.com/parallelogram-dev/parallelogram-craft-images) for sharing images from its size sets

## How a page's meta is worked out

Each value goes through the same cascade. Later steps win:

1. **Site values**, stored in the database per site and editable on production: the site name, a default description and image, and title and description patterns.
2. **The profile** for the element, from project config: ordered fallback chains for the title, description and image. A section's profile wins over its entry type's. Categories use their group's profile; Commerce products their product type's.
3. **The editor's overrides** in the SEO field, when the element's layout has one.
4. **The template**, with `seo.set(...)`.

The title and description found by steps 1–3 then go through the site's patterns. Values set by the template are used exactly as given.

Without a profile, an element's title is its own title, and its description and image are the site defaults.

### Fallback chains

A chain lists the places to look, tried in turn until one has a value:

```
seoTitle → title
summary → default
hero → gallery[0] → default
```

Each step is a field or attribute handle (`section.name` reaches into related values), optionally with an index for relation fields (`gallery[1]` is the second related asset). `default` is the site's default. Markup is stripped from text, and a related element gives its title.

### Patterns

Patterns use Craft's object-template syntax, the same as entry title formats. `{title}` is the title the chain found, `{description}` the description, `{siteName}` the site name, and anything else is read from the element:

```
{title} – {section.name} | {siteName}
```

A pattern that can't be rendered is logged, and the unpatterned text is used.

## Templates

Nothing is added to your pages automatically. Call `seo()` in the document head:

```twig
<head>
    {{ seo() }}
</head>
```

It resolves the element the URL matched. Pass another to describe a different one: `{{ seo(product) }}`.

Set values before calling it:

```twig
{% do seo.set('title', 'Search results') %}
{% do seo.set({
    description: 'Projects in Melbourne.',
    image: entry.hero.one(),
    ogType: 'article',
}) %}
```

Keys: `title`, `description`, `image` (an asset or an absolute URL), `canonical`, `robots`, `ogType`, `ogTitle` and `ogDescription`. Setting a key to null or an empty string clears it. An unknown key is an error.

`seo.meta()` returns the resolved values for templates of your own, e.g. `seo.meta().openGraph.share.title`. `seo.schema({...})` collects JSON-LD nodes; they are output from phase C.

### What it outputs

- `<title>` and the meta description
- `robots`: `noindex, nofollow` everywhere but the live environment (Settings → Live environment, `production` by default), whatever a template or editor sets
- The canonical URL: the element's URL with every query parameter removed except the allowed ones (`page` by default). Later pages of a paginated listing are canonical to themselves.
- hreflang links to the element's versions in other sites, plus `x-default` to the primary site's version, when it is live in more than one site
- Open Graph (`og:type`, `og:site_name`, `og:title`, `og:description`, `og:url`, `og:locale`, `og:image` with its size and alt text) and Twitter card tags (`summary_large_image` with an image, `summary` without)

Every value is HTML-escaped.

## The SEO field

Add the SEO field to any field layout to let editors override, per element and per site:

- the title and description (the site's patterns still apply);
- the sharing image, title and description, when they should differ for Open Graph and Twitter cards;
- robots: hide from search engines (`noindex`) and don't follow links (`nofollow`);
- leaving the element out of the sitemap;
- the canonical URL, when another page is the original. It must be an absolute `http` or `https` URL.

Empty values use the fallbacks. The field is translatable per site by default; its settings can change that. If a layout has more than one SEO field, only the first one counts. The field isn't added to GraphQL schemas yet (planned for v1.1), and its values aren't added to the search index.

Above the inputs, a preview shows the page's search result and social card as the page will output them on the live site, with the editor's unsaved changes, the profile's fallbacks and the site's patterns applied. It updates as the editor types. The title and description lengths are counted against limits set in the plugin's settings (60 and 155 characters by default), and flagged when they're over or empty. The preview works on drafts and on new entries that haven't been saved yet. For a draft, the URLs shown are the published entry's.

Templates can read the field's values as `entry.seo.texts.title`, `entry.seo.imageId`, `entry.seo.indexing.noindex` and so on (where `seo` is the field's handle).

### Sharing images

With Parallelogram Images installed and a `social` size set defined (1200×630, crop), its variant is used. Otherwise, or for an image it can't make, a 1200×630 Craft transform is generated. Both crop around the asset's focal point.

## Control panel

- **SEO → Site values** (permission: *Edit SEO values*): the site name, default description and image, and the patterns, per site.
- **SEO → Profiles** (admins): the profiles in project config. They can be changed only where admin changes are allowed, and deploy with project config. Commerce product-type profiles aren't offered in the form yet; add them to project config by hand.
- **Settings**: the live environment, the canonical query parameters, the `x-default` link, the social size set, and the title and description lengths the SEO field's preview counts against.

## Moving values between environments

Site values are database content, so they don't deploy with project config. Move them as JSON, matched by site handle:

```bash
php craft p-seo/values/export values.json
php craft p-seo/values/import values.json
```

Default image IDs are carried as they are, so they only point at the same image where asset IDs match.

## Caching

Each element's resolved meta is cached per site and carries the cache tags it was resolved under (the element, its site and the profiles that could apply to it), which Parallelogram Cache uses to purge pages. Saving site values purges the whole site. Adding, changing or removing a profile, including by applying project config on deploy, purges its section, entry type, category group or product type. Drafts, revisions and unsaved elements are always resolved fresh. Saving an element purges its own meta, so changes in its SEO field show straight away.

### Testing behind Cloudflare

When Cloudflare terminates TLS and the origin is plain HTTP, URLs follow the request's scheme. Test origins with `-H "X-Forwarded-Proto: https"`, or a full-page cache will store `http://` URLs.

## Development

```bash
composer install
composer check
```

`composer check` runs Mago (format, lint and analysis) and the unit and integration suites, which need neither Craft nor a database.

### Craft integration tests

The Craft suite boots a real Craft site from the sandbox project (`../parallelogram-craft-sandbox`), which requires this plugin through a path repository. The tests run against their own Craft install, under the `pst_` table prefix in the `craft_images_test` database, with their own app ID so they never share cached data with the Images suite.

```bash
cd ../parallelogram-craft-sandbox
bash vendor/parallelogram/craft-seo/test/Craft/install-test-db.sh
vendor/bin/phpunit -c vendor/parallelogram/craft-seo/phpunit.craft.xml
```

The console commands are tested by running them as separate processes, so their controller doesn't show in coverage.

## Licence

Proprietary (the Craft License). See [LICENSE.md](LICENSE.md).
