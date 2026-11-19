<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\base\ElementInterface;
use craft\helpers\ArrayHelper;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\support\Read;

use function in_array;

/**
 * An element's breadcrumb trail: the home page, then its profile's index
 * page, then its ancestors in a structure (those with URLs), then the
 * element itself. A step whose URL is already in the trail is left out, so
 * the home page's own trail is just the home page, and an index page that is
 * also an ancestor appears once. The index page is left out when it is the
 * element itself. Elements outside structures go from the home page (and
 * index page) straight to themselves.
 *
 * The ancestors and index page are read here rather than in a template, so
 * each is recorded as an element the page used; a page cache then purges
 * the page when one of them is renamed.
 *
 * @internal
 */
final class Crumbs
{
    /**
     * @return list<Crumb>
     */
    public static function for(ElementInterface $element, Crumb $home, ?string $url, ?Crumb $index = null): array
    {
        $own   = new Crumb(self::title($element), (string) $url);
        $steps = [...self::indexStep($index, $own), ...self::ancestors($element), $own];
        $trail = [$home];
        $seen  = [$home->url];

        foreach ($steps as $crumb) {
            if ('' === $crumb->url || in_array($crumb->url, $seen, strict: true)) {
                continue;
            }

            $trail[] = $crumb;
            $seen[]  = $crumb->url;
        }

        return $trail;
    }

    /**
     * The index page a profile names ({@see IndexPages}), as a breadcrumb
     * step in the given site. Null when there is none, or it has no URL.
     */
    public static function index(string $reference, int $siteId): ?Crumb
    {
        $page = IndexPages::find($reference, $siteId);
        $url  = $page?->getUrl();

        if (null !== $page) {
            Craft::$app->getElements()->collectCacheInfoForElement($page);
        }

        return null === $page || null === $url ? null : new Crumb(self::title($page), $url);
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

            Craft::$app->getElements()->collectCacheInfoForElement($ancestor);
            $crumbs[] = new Crumb(self::title($ancestor), (string) $ancestor->getUrl());
        }

        return $crumbs;
    }

    /**
     * @return list<Crumb>
     */
    private static function indexStep(?Crumb $index, Crumb $own): array
    {
        return null === $index || $own->url === $index->url ? [] : [$index];
    }

    private static function title(ElementInterface $element): string
    {
        return Read::scalar(ArrayHelper::getValue($element, key: 'title'));
    }
}
