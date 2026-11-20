<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

/**
 * A root file an editor is adding, with its starter text for the site
 * they're on.
 *
 * @api
 */
final readonly class RootFileDraft
{
    public function __construct(
        public RootFile $file,
        public string $body,
    ) {}
}
