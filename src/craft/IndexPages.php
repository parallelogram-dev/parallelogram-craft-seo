<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\db\Query;
use craft\db\Table;
use parallelogram\seo\profiles\IndexPageReference;
use parallelogram\seo\support\Read;

use function is_subclass_of;

/**
 * Finds the index page a profile names, in a site: an element (by the Link
 * reference's UID or ID, or an older bare UID), or the element at an address
 * or URI in the site ({@see IndexPageReference}).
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
        $parsed = IndexPageReference::parse($reference);
        $row    = Read::array(null === $parsed ? null : self::row($parsed, $siteId));
        $type   = Read::string($row['type'] ?? null);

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
    private static function row(IndexPageReference $reference, int $siteId): mixed
    {
        $where = match ($reference->kind) {
            IndexPageReference::UID => ['elements.uid' => $reference->value],
            IndexPageReference::ID  => ['elements.id' => (int) $reference->value],
            default                 => ['elements_sites.uri' => $reference->value],
        };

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
            ->andWhere($where)
            ->one();
    }
}
