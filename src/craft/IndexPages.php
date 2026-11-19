<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\db\Query;
use craft\db\Table;
use craft\helpers\StringHelper;
use parallelogram\seo\support\Read;

use function is_subclass_of;

/**
 * Finds the index page a profile names, in a site: an entry's UID, or a URI
 * relative to the site.
 *
 * The reference is looked up with a plain query first and the element then
 * loaded by ID, so a page's cached meta depends on the index page alone,
 * not on every element of its type.
 *
 * @internal
 */
final class IndexPages
{
    /**
     * Null when the reference is blank, or the page isn't found or isn't
     * live in the site.
     */
    public static function find(string $reference, int $siteId): ?ElementInterface
    {
        $row  = Read::array('' === $reference ? null : self::row($reference, $siteId));
        $type = Read::string($row['type'] ?? null);

        return self::element(
            is_subclass_of($type, ElementInterface::class)
                ? $type::find()
                    ->id(Read::int($row['id'] ?? null))
                    ->siteId($siteId)
                    ->one()
                : null,
        );
    }

    private static function element(mixed $found): ?ElementInterface
    {
        return $found instanceof ElementInterface ? $found : null;
    }

    /**
     * The ID and type of the element the reference points at in the site.
     */
    private static function row(string $reference, int $siteId): mixed
    {
        return (new Query())->select(['elements.id', 'elements.type'])
            ->from(['elements' => Table::ELEMENTS])
            ->innerJoin(
                ['elements_sites' => Table::ELEMENTS_SITES],
                on: '[[elements_sites.elementId]] = [[elements.id]]',
            )
            ->where([
                'elements_sites.siteId' => $siteId,
                'elements.dateDeleted'  => null,
                'elements.draftId'      => null,
                'elements.revisionId'   => null,
            ])
            ->andWhere(
                StringHelper::isUUID($reference)
                    ? ['elements.uid' => $reference]
                    : ['elements_sites.uri' => $reference],
            )
            ->one();
    }
}
