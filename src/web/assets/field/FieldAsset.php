<?php

declare(strict_types=1);

namespace parallelogram\seo\web\assets\field;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;
use Override;

/**
 * The SEO field's script and styles: the live search-result and social-card
 * preview, and the character counts.
 *
 * @internal
 */
final class FieldAsset extends AssetBundle
{
    #[Override]
    public function init(): void
    {
        $this->sourcePath = __DIR__ . '/dist';
        $this->depends    = [CpAsset::class];
        $this->js         = ['field.js'];
        $this->css        = ['field.css'];

        parent::init();
    }
}
