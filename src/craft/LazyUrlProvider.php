<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Closure;
use Override;
use parallelogram\craftkit\urls\SiteUrl;
use parallelogram\craftkit\urls\UrlProviderInterface;

/**
 * A URL provider that builds the real one only when URLs are asked for, so
 * registering it costs nothing on requests that never ask.
 *
 * @internal
 */
final readonly class LazyUrlProvider implements UrlProviderInterface
{
    /**
     * @param Closure(): UrlProviderInterface $provider
     */
    public function __construct(
        private Closure $provider,
    ) {}

    /**
     * @return iterable<SiteUrl>
     */
    #[Override]
    public function urls(int $siteId): iterable
    {
        return ($this->provider)()->urls($siteId);
    }
}
