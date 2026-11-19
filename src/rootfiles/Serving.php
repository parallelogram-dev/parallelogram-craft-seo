<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

/**
 * Where a root file is being served: the environment's name, whether it's
 * the live environment, and whether render errors may be shown.
 *
 * @api
 */
final readonly class Serving
{
    public function __construct(
        public string $environment,
        public bool $live = false,
        public bool $devMode = false,
    ) {}
}
