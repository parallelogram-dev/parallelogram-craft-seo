<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\values\Identity;

/**
 * The site a page belongs to, as its JSON-LD graph describes it.
 *
 * @api
 */
final readonly class GraphSite
{
    /**
     * @param string $url The site's home page URL.
     * @param string $language The site language, e.g. `en-AU`.
     */
    public function __construct(
        public string $url,
        public string $name,
        public string $language,
        public Identity $identity = new Identity(),
        public ?SocialImage $logo = null,
    ) {}
}
