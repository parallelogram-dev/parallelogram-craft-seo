<?php

declare(strict_types=1);

namespace parallelogram\seo\events;

use craft\base\ElementInterface;
use yii\base\Event;

/**
 * Fired on {@see \parallelogram\seo\Plugin} before a page's JSON-LD graph is
 * rendered, after the template's `seo.schema(...)` nodes have been merged
 * in. Change `$graph` to add, change or remove nodes.
 *
 * @api
 */
final class ModifyGraphEvent extends Event
{
    /**
     * @param list<array<array-key, mixed>> $graph
     * @param ElementInterface|null $element The element the page shows, if any.
     */
    public function __construct(
        public array $graph,
        public ?ElementInterface $element = null,
    ) {
        parent::__construct();
    }
}
