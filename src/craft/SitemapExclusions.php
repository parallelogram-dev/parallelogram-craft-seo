<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Closure;
use craft\helpers\ArrayHelper;
use craft\models\FieldLayout;
use parallelogram\seo\fields\SeoField;
use parallelogram\seo\support\Read;
use yii\db\Expression;

use function count;
use function implode;

/**
 * The query condition that leaves out elements an editor has opted out of
 * the sitemap: those whose SEO field asks for `noindex` or for sitemap
 * exclusion.
 *
 * It reads the field's stored JSON straight from the content column, one
 * check per field layout (the first SEO field in each layout, the same one
 * the meta uses), so whole sitemaps are counted and paged in the database
 * on MySQL and Postgres alike.
 *
 * @internal
 */
final readonly class SitemapExclusions
{
    public const array FLAGS = ['noindex', 'excludeFromSitemap'];

    /**
     * @param list<FieldLayout> $layouts
     * @param Closure(list<string>): string $jsonExtract SQL that reads the given path from the content column (Craft's query builder's `jsonExtract()`).
     */
    public function __construct(
        private array $layouts,
        private Closure $jsonExtract,
    ) {}

    /**
     * The layout element UID of the layout's first SEO field, or an empty
     * string when it has none.
     */
    private static function seoFieldUid(FieldLayout $layout): string
    {
        foreach ($layout->getCustomFields() as $field) {
            if ($field instanceof SeoField) {
                return Read::string(ArrayHelper::getValue($field, key: 'layoutElement.uid'));
            }
        }

        return '';
    }

    /**
     * Null when no layout has an SEO field, so nothing can be opted out.
     *
     * @return array<array-key, mixed>|null
     */
    public function condition(): ?array
    {
        $optedOut = ['or'];

        foreach ($this->layouts as $layout) {
            $uid = self::seoFieldUid($layout);

            if ('' === $uid) {
                continue;
            }

            $optedOut[] = ['and', ['elements.fieldLayoutId' => $layout->id], $this->flagged($uid)];
        }

        return 1 === count($optedOut) ? null : ['not', $optedOut];
    }

    private function flagged(string $uid): Expression
    {
        $checks = [];

        foreach (self::FLAGS as $flag) {
            $value    = ($this->jsonExtract)([$uid, $flag]);
            $checks[] = "COALESCE({$value}, '') = 'true'";
        }

        return new Expression('(' . implode(' OR ', $checks) . ')');
    }
}
