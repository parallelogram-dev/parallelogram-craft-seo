<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\models\Site;
use parallelogram\seo\rootfiles\RootFileSandbox;
use parallelogram\seo\values\SiteValuesRepositoryInterface;
use Twig\Error\Error;
use yii\base\Exception;

/**
 * Renders a root-file body for a site in the sandbox, with the values bodies
 * can use:
 *
 * - `site`: the site's `name`, `handle`, `url` and `language`
 * - `siteName`: the SEO site name, or the site's own name
 * - `description`: the site's default description
 * - `sitemapUrl`: the URL of the site's sitemap index
 * - `craft.entries(section, limit)`: a section's indexable pages
 *
 * @internal
 */
final readonly class RootFileRenderer
{
    /**
     * @param array<array-key, mixed>|null $exclusion The sitemap opt-out condition, or null when nothing can be opted out.
     */
    public function __construct(
        private RootFileSandbox $sandbox,
        private SiteValuesRepositoryInterface $values,
        private SeoService $seo,
        private ?array $exclusion,
    ) {}

    /**
     * @throws Error When the body can't be rendered.
     * @throws Exception When the sitemap's URL can't be made.
     */
    public function render(string $body, Site $site): string
    {
        $siteId = (int) $site->id;
        $values = $this->values->forSite($siteId);

        return $this->sandbox->render($body, [
            'site'        => [
                'name'     => $site->getName(),
                'handle'   => (string) $site->handle,
                'url'      => (string) $site->getBaseUrl(),
                'language' => $site->language,
            ],
            'siteName'    => '' === $values->siteName ? $site->getName() : $values->siteName,
            'description' => $values->defaults->description,
            'sitemapUrl'  => SitemapService::indexUrl($siteId),
            'craft'       => new SandboxEntries($siteId, $this->seo, $this->exclusion),
        ]);
    }
}
