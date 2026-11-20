<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * What the CP tells editors about a kind of tracker: its name, group, what
 * its ID looks like, where to find it, and the vendor's help page.
 *
 * @api
 */
final readonly class TrackerInfo
{
    /**
     * @param string $placeholder An example ID, such as `G-XXXXXXXXXX`.
     * @param string $where Where the vendor shows the ID, in a sentence.
     */
    public function __construct(
        public string $label,
        public TrackerGroup $group,
        public string $placeholder = '',
        public string $where = '',
        public string $helpUrl = '',
    ) {}
}
