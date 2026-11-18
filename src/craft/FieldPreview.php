<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\models\Settings;
use yii\base\InvalidConfigException;

/**
 * An element's meta as the editor has it, for the SEO field's preview:
 * unsaved values included, as on the live site, at the URL the published
 * element has (or the site's home page while it has none).
 *
 * @internal
 */
final class FieldPreview
{
    /**
     * @throws InvalidConfigException When the element's site or profile keys can't be read.
     */
    public static function meta(ElementInterface $element, SeoService $seo, Settings $settings): Meta
    {
        $site = $element->getSite();

        return $seo->preview($element, (int) $site->id, new PageContext(
            new PageRequest($element->getCanonical()->getUrl() ?? (string) $site->getBaseUrl()),
            $site->language,
            live: true,
            canonicalParams: $settings->canonicalParamList(),
        ));
    }
}
