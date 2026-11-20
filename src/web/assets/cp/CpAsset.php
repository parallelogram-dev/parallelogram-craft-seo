<?php

declare(strict_types=1);

namespace parallelogram\seo\web\assets\cp;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset as CraftCpAsset;
use Override;
use parallelogram\craftkit\craft\cp\UiKitAsset;

/**
 * The SEO pages' script and styles: social profiles recognised from their
 * address, guided tracker adding, consent filtered to the trackers added,
 * and the root-file types. The script is an ES module that imports
 * craft-kit's CP UI kit through the import map UiKitAsset registers.
 *
 * @internal
 */
final class CpAsset extends AssetBundle
{
    #[Override]
    public function init(): void
    {
        $this->sourcePath = __DIR__ . '/dist';
        $this->depends    = [CraftCpAsset::class, UiKitAsset::class];
        $this->js         = ['cp.js'];
        $this->jsOptions  = ['type' => 'module'];
        $this->css        = ['cp.css'];

        parent::init();
    }
}
