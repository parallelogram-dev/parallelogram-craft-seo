<?php

declare(strict_types=1);

namespace parallelogram\seo\models;

use craft\base\Model;
use craft\helpers\App;
use Override;
use parallelogram\seo\support\Read;

use function explode;

/**
 * Plugin settings, stored in project config.
 *
 * @api
 */
final class Settings extends Model
{
    /**
     * Query parameters kept in canonical URLs, comma-separated.
     */
    public string $canonicalParams = 'page';

    /**
     * The description length the SEO field's preview counts against.
     */
    public int $descriptionLimit = 155;

    /**
     * The handle of an asset field holding alt text, used for a sharing
     * image whose asset has no alt text of its own. Empty to use only the
     * asset's own alt text.
     */
    public string $imageAltField = '';

    /**
     * The environment (`CRAFT_ENVIRONMENT`) where pages may be indexed.
     * Everywhere else robots is `noindex, nofollow`. Accepts an environment
     * variable, e.g. `$SEO_LIVE_ENVIRONMENT`.
     */
    public string $liveEnvironment = 'production';

    /**
     * The Parallelogram Images size set used for sharing images, when that
     * plugin is installed.
     */
    public string $socialSizeSet = 'social';

    /**
     * The title length the SEO field's preview counts against.
     */
    public int $titleLimit = 60;

    /**
     * Whether trackers are output as ParallelogramJS DeferTracker blocks,
     * which it loads after the first interaction, rather than as each
     * vendor's own snippet. Off by default: DeferTracker needs
     * `seo.trackingBody()` and the site's JavaScript adapters, and without
     * them nothing would load.
     */
    public bool $useParallelogramJs = false;

    /**
     * Whether pages in more than one site get an `x-default` hreflang link
     * to the primary site's version.
     */
    public bool $xDefault = true;

    /**
     * @return list<string>
     */
    public function canonicalParamList(): array
    {
        return Read::strings(explode(',', $this->canonicalParams));
    }

    public function isLive(string $environment): bool
    {
        return Read::string(App::parseEnv($this->liveEnvironment)) === $environment;
    }

    /**
     * @return array<array-key, mixed>
     */
    #[Override]
    protected function defineRules(): array
    {
        return [
            [['liveEnvironment', 'socialSizeSet'], 'required'],
            [['canonicalParams', 'imageAltField', 'liveEnvironment', 'socialSizeSet'], 'string'],
            [['useParallelogramJs', 'xDefault'], 'boolean'],
            [['titleLimit', 'descriptionLimit'], 'integer', 'min' => 1],
        ];
    }
}
