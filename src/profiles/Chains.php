<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

/**
 * A profile's three fallback chains.
 *
 * @api
 */
final readonly class Chains
{
    public function __construct(
        public Chain $title = new Chain(['title']),
        public Chain $description = new Chain([Chain::DEFAULT]),
        public Chain $image = new Chain([Chain::DEFAULT]),
    ) {}
}
