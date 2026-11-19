<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\helpers\ArrayHelper;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\support\Read;

/**
 * An element's breadcrumb trail: the home page, then its ancestors in a
 * structure (those with URLs), then the element itself. A step with the
 * same URL as the one before it is left out, so the home page's own trail
 * is just the home page. Elements outside structures go straight from the
 * home page to themselves.
 *
 * @internal
 */
final class Crumbs
{
    /**
     * @return list<Crumb>
     */
    public static function for(ElementInterface $element, Crumb $home, ?string $url): array
    {
        $trail = [$home];
        $last  = $home->url;

        foreach ([...self::ancestors($element), new Crumb(self::title($element), (string) $url)] as $crumb) {
            if ('' === $crumb->url || $last === $crumb->url) {
                continue;
            }

            $trail[] = $crumb;
            $last    = $crumb->url;
        }

        return $trail;
    }

    /**
     * @return list<Crumb>
     */
    private static function ancestors(ElementInterface $element): array
    {
        $canonical = $element->getCanonical();

        if (null === $canonical->structureId) {
            return [];
        }

        $crumbs = [];

        foreach ($canonical->getAncestors()->all() as $ancestor) {
            if (! $ancestor instanceof ElementInterface) {
                continue;
            }

            $crumbs[] = new Crumb(self::title($ancestor), (string) $ancestor->getUrl());
        }

        return $crumbs;
    }

    private static function title(ElementInterface $element): string
    {
        return Read::scalar(ArrayHelper::getValue($element, key: 'title'));
    }
}
