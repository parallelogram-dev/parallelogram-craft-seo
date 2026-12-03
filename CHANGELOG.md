# Release Notes for Parallelogram SEO

## 1.0.0-rc1 - 2026-12-03

### Changed
- First release candidate, published publicly on Packagist. No code changes since the previous release.

## 0.1.9 - 2026-12-02

### Fixed
- A GIF is no longer used as a sharing image, as an SVG isn't. Without Parallelogram Images' variants a GIF fell back to a Craft transform made while the page rendered, and cropping a GIF makes Imagick open every frame at once. One such page grew a php-fpm worker to 7 GB and the server's out-of-memory killer stopped MySQL and then PHP. The profile's image list now goes on to its next image, or to the site's default.

## 0.1.8 - 2026-11-26

### Added
- A profile's share image list can hold a chosen image (`asset:{uid}` in the chain), added with **Choose an image…** in the profile editor, so every page of a section can share one fixed image, as SEOmatic's Content SEO "Custom image" did. A chosen image that has been deleted is skipped.

### Changed
- Where admin changes aren't allowed, the Profiles page explains that profiles are released with the site's code and that each page's SEO field and the Site values can still be changed there.

## 0.1.7 - 2026-11-25

### Fixed
- Sharing images skip files social networks can't show. An SVG, or an asset that isn't an image, no longer becomes `og:image`: the editor's image and then each step of the profile's image chain are tried in turn until one makes a sharing image, ending at the site default. A site whose partner logos were SVGs shared the logo files; they now fall back to the next step, as SEOmatic did.

## 0.1.6 - 2026-11-24

### Changed
- **Load trackers with ParallelogramJS** is off by default, so trackers are output as each vendor's own snippet unless a site turns it on. With it on, trackers wait for ParallelogramJS's DeferTracker, which needs `seo.trackingBody()` and the site's JavaScript adapters; sites without them output no analytics at all. Sites that saved the setting keep their choice.

## 0.1.5 - 2026-11-24

### Fixed
- A site whose SEO site name is blank is named after the Craft site in titles, descriptions, `og:site_name` and the home breadcrumb, so a new site's title no longer ends with a dangling separator ("Homepage |") before its SEO settings are filled in. The settings still show the field blank. Run `php craft clear-caches/all` after updating.

## 0.1.4 - 2026-11-23

### Fixed
- Only headings and other short pieces before a text's first real paragraph are left out of descriptions; short pieces after it, such as the items of a list the paragraph introduces, are kept. Run `php craft clear-caches/all` after updating.

## 0.1.3 - 2026-11-23

### Fixed
- A line break (`<br>`) reads as a space within its paragraph rather than ending it, so text after a line break is no longer dropped as a short piece. Run `php craft clear-caches/all` after updating.

## 0.1.2 - 2026-11-23

### Fixed
- An organisation type of `none` reads as `Organization`. SEOmatic stores `none` for an unset type and imports carried it over, so the JSON-LD said `"@type": "none"`. Run `php craft clear-caches/all` after updating.

## 0.1.1 - 2026-11-23

### Fixed
- A fallback chain step that names a Matrix field reads its blocks' text even when the blocks have titles (Craft 5 Matrix blocks are nested entries and often do). Before, a page whose first block had a title was described by that title alone. Related entries still read as their titles.
- Text from markup is read paragraph by paragraph: headings and other pieces under 50 characters are left out when the text has a real paragraph, so a page built from blocks is described by its prose rather than its first heading. With no paragraph that long, every piece is used as before.
- Option fields in blocks (dropdowns, radio buttons, checkboxes and the like) are no longer read as text, so a heading-size option such as `h1` doesn't appear in descriptions.

### Changed
- `parallelogram\seo\meta\Prose` holds the paragraph handling.
- Cached meta keeps the old descriptions until caches are cleared: run `php craft clear-caches/all` after updating.

## 0.1.0 - 2026-11-23

### Changed

- The Root files section is now called **Site crawler files**, at `admin/p-seo/crawler-files`; its "Add a root file" button reads "Add a file".
- Site values page in tabs (General, Organisation, Social profiles). The organisation type is a searchable picker grouped into organisations and local businesses, and its name is a pattern (`{siteName}` by default). Social profiles are rows with a network, recognised from the address, and a warning when the address is on another network; they still feed `sameAs`.
- Local businesses can give an address, phone, email and opening hours, output in the Organization node.
- Tracking page: **Add a tracker** with a guided, checked ID, trackers grouped into analytics, advertising and behaviour, more than one of the same tracker, IDs kept from pasted snippets, and a line on each saying what consent it waits for and where it's output. `Plugin::EVENT_REGISTER_TRACKER_TYPES` adds tracker types.
- Consent: plain names for each consent type, presets, only the types the trackers use, and country rows with their own preset. Without ParallelogramJS, Microsoft Advertising, Meta and TikTok wait for consent like the other advertising trackers; once loaded, their own consent controls follow later changes, so a withdrawal is honoured.
- **Load trackers with ParallelogramJS** moved to the plugin's settings, for every site, with the Advanced mode switch.
- Profiles: listed by what they apply to, with their schema type, sitemap status and warnings; **New profile** chooses its section, entry type, category group or product type once. The editor's title, description and share image are lists of the target's fields to try in order, dragged into place, ending at the site default, beside a live sample of a page. Schema types and properties are picked from a bundled copy of schema.org 30.1 (see THIRD-PARTY-NOTICES.md), with Google's required and recommended properties first and added in one go. Index pages are chosen with Craft's own Link field (an entry, a category or an address) and stored in its value format with UIDs (`{entry:<uid>:url}`); older bare UIDs and URIs still work. "Include in sitemap" offers Yes, No or Same as the entry type. Chains and property lines can still be typed in Advanced mode.
- Root files: each file's status and an on/off switch per site, **Add a root file** for Android and Apple app links, site verification files and app-ads.txt (and, in Advanced mode, any path), and technical columns in Advanced mode only.


### Added
- Profiles in project config: fallback chains for the title, description and image of each section, entry type, category group or Commerce product type, plus a schema type and property mapping for JSON-LD. A section's profile wins over its entry type's. Changes, including those applied on deploy, purge the pages they affect.
- Site values in the database, per site: site name, default description and image, and title and description patterns in Craft's object-template syntax. Saving them purges the site.
- `php craft p-seo/values/export` and `import`, moving site values between environments as JSON keyed by site handle.
- `{{ seo() }}`, outputting the title, description, robots, canonical URL, hreflang links, Open Graph and Twitter card tags, and the `seo` global with `seo.set(...)`, `seo.meta()` and `seo.schema(...)`.
- Robots meta that is `noindex, nofollow` outside the live environment.
- Canonical URLs that keep only allowed query parameters, with paginated pages canonical to themselves.
- hreflang links to an element's live versions in other sites, with an optional `x-default`.
- Sharing images from Parallelogram Images' `social` size set, or a 1200×630 Craft transform, cropped around the focal point.
- Resolved meta cached per element and site with craft-kit cache tags, replayed when served from the cache.
- Control panel pages for site values and profiles, and permissions for editing values and site-root files.
- The SEO field: per-element, per-site overrides for the title, description, sharing image, sharing title and description, robots (`noindex`, `nofollow`), sitemap exclusion and canonical URL, with a live preview of the search result and social card and title and description length counts. Translatable per site by default.
- Settings for the title and description lengths the preview counts against (60 and 155 by default).
- JSON-LD from `{{ seo() }}`: one `@graph` with the site's Organization and WebSite, the WebPage, its BreadcrumbList and the page's main entity, linked by stable `@id`s. A WebSite `SearchAction` when the site has a search URL.
- Organisation values per site: schema.org type, name, logo, profiles elsewhere (`sameAs`) and site search URL, included in the values export and import.
- Schema types and property mappings in profiles: property paths mapped to fallback chains, with fixed values in quotes, typed nested objects (`offers.price` makes an `Offer`) and schema.org availability URLs. Page types type the WebPage itself.
- `seo.schema(...)` merges a node into the graph by `@id`, or adds it, and `Plugin::EVENT_MODIFY_GRAPH` lets modules change the graph before it is rendered.
- Index pages in profiles: an entry UID or site URI shown in breadcrumbs between the home page and the page, and in the BreadcrumbList.
- Breadcrumb ancestors and index pages are recorded as elements the page used, so a full-page cache purges the page when one of them is renamed.
- Sitemaps: `/sitemap.xml` indexes `/sitemaps/{group}-{n}.xml` for each section, every single together, and each category group with URLs, paged at 1,000 URLs, with `lastmod`, hreflang links (`xhtml:link`) and one image (`image:image`) per page. Elements whose SEO field asks for `noindex` or sitemap exclusion are left out, checked in the database. `X-Robots-Tag: noindex` outside the live environment.
- Sitemap rules in profiles: include, priority and change frequency, each from the most specific profile that sets it.
- `Plugin::EVENT_REGISTER_SITEMAP_GROUPS` for adding sitemap groups such as Commerce product types.
- Untitled related elements, such as Matrix blocks, read as the text of their fields, and a step without an index joins every block (`Step::$indexed`).
- Error pages (4xx and 5xx responses) are `noindex` with no canonical URL.
- A title that fell back to the site name skips the title pattern, so it isn't repeated.
- Sharing titles (`og:title`, `twitter:title`) are the page's title without the site's pattern.
- `og:image:alt` and `twitter:image:alt` fall back to an asset field named by the new Image alt text field setting when the asset has no alt text of its own.
- The default robots.txt keeps crawlers out of `/cpresources/`, `/vendor/`, `/.env` and `/cache/`.
- Descriptions found by fallback chains are shortened to the description limit on a word boundary with an ellipsis; typed and template-set descriptions are used as given.
- Cached meta, sitemaps, root files and the logo are keyed by the request's scheme and host and the site's base URL, so one host or scheme never fills the cache another is served from.
- Sitemaps cached with Craft's query tags, the site's tag and their profiles' tags, keyed by project config's modification time.
- The sitemaps as a craft-kit URL provider, for Parallelogram Cache's warming, and `SitemapService::indexUrl()` for robots.txt.
- The organisation's logo cached with its asset's tag instead of being looked up on every page.
- Root files: robots.txt, humans.txt, llms.txt, `/.well-known/security.txt` and ads.txt served from each site's root, with default bodies for the first three, and more files added by admins. Paths, content types and environments are kept in project config; each site's Twig body is kept in the database, travels with the values export and import, and is edited under **SEO → Root files** with a preview.
- Root-file bodies render in a strict Twig sandbox with a short allowlist of tags, filters, functions and tests, and `craft.entries()` for listing a section's indexable pages in llms.txt.
- robots.txt disallows everything outside the live environment.
- Rendered root files cached with the site's, the file's and the listed entries' tags; editing a body purges only that file on that site.
- Tracking, per site, for the ParallelogramJS DeferTracker adapters (GA4, Google Ads, Tag Manager, Meta, TikTok, Pinterest, LinkedIn, Microsoft Advertising, HubSpot, Hotjar, Clarity, Plausible and Fathom), edited under **SEO → Tracking** with its own permission. Ids are checked against each tracker's format. Output only in the live environment.
- `seo.trackingBody()`, outputting DeferTracker blocks with ParallelogramJS. Without it, `seo()` outputs each vendor's own snippet and `seo.trackingBody()` their no-JavaScript fallbacks.
- Google Consent Mode v2 defaults per site, with region defaults and `wait_for_update`, sent before any tag, and updated by a `p-seo:consent` event on `window`.
- `seo.nonce(...)`, giving tracking scripts a CSP nonce.
- With Consent Mode on and without ParallelogramJS, vendors with a consent category (Meta, TikTok, Pinterest, LinkedIn, Microsoft Advertising, HubSpot, Hotjar, Clarity) are held in inert templates until a `p-seo:consent` event grants `analytics_storage` or `ad_storage`, and their no-JavaScript fallbacks are left out. Consent so far is kept in `window.pSeoConsent`, which a banner can also set before the page loads.
