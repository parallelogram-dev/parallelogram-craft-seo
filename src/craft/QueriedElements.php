<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\elements\db\ElementQueryInterface;

use function array_filter;
use function array_values;

/**
 * Runs an element query and keeps only the elements, whatever the query's
 * declared results.
 *
 * @internal
 */
final class QueriedElements
{
    /**
     * @return list<ElementInterface>
     */
    public static function all(ElementQueryInterface $query): array
    {
        return array_values(array_filter(
            $query->all(),
            static fn(mixed $element): bool => $element instanceof ElementInterface,
        ));
    }
}
