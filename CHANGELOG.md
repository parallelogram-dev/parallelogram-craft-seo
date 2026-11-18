# Release Notes for Parallelogram SEO

## 0.1.0 - Unreleased

### Added
- Profiles in project config: fallback chains for the title, description and image of each section, entry type, category group or Commerce product type, plus a schema type for JSON-LD. A section's profile wins over its entry type's. Changes, including those applied on deploy, purge the pages they affect.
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
