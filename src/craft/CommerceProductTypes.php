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
     * The product types a Commerce plugin object offers; none for anything
     * else, such as no plugin at all.
     *
     * @return list<object>
     */
    public static function fromPlugin(mixed $commerce): array
    {
        return self::types(self::service($commerce));
    }

    /**
     * @return list<object>
     */
    public static function installed(): array
    {
        return self::fromPlugin(Craft::$app->getPlugins()->getPlugin('commerce'));
    }

    private static function service(mixed $commerce): mixed
    {
        return is_object($commerce) && method_exists($commerce, 'getProductTypes')
            ? $commerce->getProductTypes()
            : null;
    }

    /**
     * @return list<object>
     */
    private static function types(mixed $service): array
    {
        return array_values(array_filter(
            Read::array(
                is_object($service) && method_exists($service, 'getAllProductTypes')
                    ? $service->getAllProductTypes()
                    : [],
            ),
            is_object(...),
        ));
    }
}
