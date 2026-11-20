<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use parallelogram\seo\support\Read;

use function array_filter;
use function array_values;
use function is_object;
use function method_exists;

/**
 * Commerce's product types, when Commerce is installed, without depending on
 * Commerce. Everything that uses them takes them as plain objects, so only
 * this lookup needs Commerce itself.
 *
 * @internal
 */
final class CommerceProductTypes
{
    /**
     * @return list<object>
     */
    public static function installed(): array
    {
        $commerce = Craft::$app->getPlugins()->getPlugin('commerce');
        $service  = null !== $commerce && method_exists($commerce, 'getProductTypes') ? $commerce->getProductTypes() : null;
        $types    = is_object($service) && method_exists($service, 'getAllProductTypes') ? $service->getAllProductTypes() : [];

        return array_values(array_filter(Read::array($types), is_object(...)));
    }
}
