<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\models\Site;
use parallelogram\seo\events\ModifyGraphEvent;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\Plugin;
use parallelogram\seo\schema\Entity;
use parallelogram\seo\schema\GraphBuilder;
use parallelogram\seo\schema\GraphMerger;
use parallelogram\seo\schema\GraphSite;
use parallelogram\seo\values\SiteValues;
use yii\base\Event;
use yii\base\InvalidConfigException;

/**
 * Builds a page's JSON-LD graph for a Craft site: the site's facts and logo,
 * the built-in nodes, the template's nodes, then
 * {@see Plugin::EVENT_MODIFY_GRAPH}.
 *
 * @internal
 */
final class Graphs
{
    /**
     * @param list<array<array-key, mixed>> $nodes Nodes the template added with `seo.schema(...)`.
     *
     * @return list<array<array-key, mixed>>
     */
    public static function graph(
        GraphSite $site,
        Meta $meta,
        ?Entity $entity,
        ?ElementInterface $element,
        array $nodes,
    ): array {
        $event = new ModifyGraphEvent(
            GraphMerger::merge((new GraphBuilder($site))->build($meta, $entity), $nodes),
            $element,
        );
        Event::trigger(Plugin::class, Plugin::EVENT_MODIFY_GRAPH, $event);

        return $event->graph;
    }

    /**
     * The site as the graph describes it. Its name is the SEO site name, or
     * Craft's site name when that is blank.
     *
     * @throws InvalidConfigException When the logo's URL can't be made.
     */
    public static function site(Site $site, SiteValues $values, Logos $logos): GraphSite
    {
        $logoId = $values->identity->logoId;

        return new GraphSite(
            (string) $site->getBaseUrl(),
            '' === $values->siteName ? $site->getName() : $values->siteName,
            $site->language,
            $values->identity,
            null === $logoId ? null : $logos->logo($logoId),
        );
    }
}
