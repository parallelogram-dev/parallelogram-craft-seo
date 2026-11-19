<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\elements\Entry;
use Override;
use parallelogram\seo\rootfiles\EntryListInterface;
use yii\base\InvalidConfigException;

use function max;
use function min;

use const DATE_ATOM;

/**
 * `craft.entries()` in root-file bodies: a section's indexable pages on one
 * site, as plain values, with descriptions from the SEO cascade.
 *
 * @internal
 */
final readonly class SandboxEntries implements EntryListInterface
{
    /**
     * @param array<array-key, mixed>|null $exclusion The sitemap opt-out condition, or null when nothing can be opted out.
     */
    public function __construct(
        private int $siteId,
        private SeoService $seo,
        private ?array $exclusion,
    ) {}

    /**
     * @throws InvalidConfigException When an entry's profile keys can't be read.
     */
    #[Override]
    public function entries(string $section, int $limit = 100): array
    {
        $query = Entry::find()
            ->section($section)
            ->siteId($this->siteId)
            ->uri(':notempty:')
            ->limit(min(max($limit, 1), self::MAX_LIMIT));

        if (null !== $this->exclusion) {
            $query->andWhere($this->exclusion);
        }

        $entries = [];

        foreach (QueriedElements::all($query) as $entry) {
            $entries[] = [
                'title'       => (string) $entry->title,
                'url'         => (string) $entry->getUrl(),
                'description' => $this->seo->resolved($entry, $this->siteId)->description ?? '',
                'updated'     => $entry->dateUpdated?->format(DATE_ATOM) ?? '',
            ];
        }

        return $entries;
    }
}
