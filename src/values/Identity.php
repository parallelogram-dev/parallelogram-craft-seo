<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function explode;
use function is_string;
use function str_contains;

/**
 * Who publishes a site, for its JSON-LD Organization and WebSite nodes: the
 * organisation's schema.org type, its name (blank for the site name), logo
 * and profiles elsewhere (`sameAs`), and an optional site search URL.
 *
 * @api
 */
final readonly class Identity
{
    public const string DEFAULT_TYPE = 'Organization';

    public const string SEARCH_TERM = '{search_term_string}';

    /**
     * @param list<string> $sameAs Profile URLs, e.g. the organisation's Instagram and LinkedIn pages.
     * @param string $searchUrl The site's search URL with {@see SEARCH_TERM} where the query goes, or blank for none.
     */
    public function __construct(
        public string $type = self::DEFAULT_TYPE,
        public string $name = '',
        public ?int $logoId = null,
        public array $sameAs = [],
        public string $searchUrl = '',
    ) {}

    /**
     * Reads identity values from a form, an export file or a database row.
     * `sameAs` may be a list or text with one URL per line.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = Read::string($data['type'] ?? null);

        return new self(
            '' === $type ? self::DEFAULT_TYPE : $type,
            Read::string($data['name'] ?? null),
            Read::int($data['logoId'] ?? null),
            self::urls($data['sameAs'] ?? null),
            Read::string($data['searchUrl'] ?? null),
        );
    }

    /**
     * @return list<string>
     */
    private static function urls(mixed $value): array
    {
        return Read::strings(is_string($value) ? explode("\n", $value) : $value);
    }

    /**
     * Whether the search URL says where the query goes, so a SearchAction
     * can be offered.
     */
    public function hasSearch(): bool
    {
        return str_contains($this->searchUrl, self::SEARCH_TERM);
    }

    /**
     * @return array{type: string, name: string, logoId: int|null, sameAs: list<string>, searchUrl: string}
     */
    public function toArray(): array
    {
        return [
            'type'      => $this->type,
            'name'      => $this->name,
            'logoId'    => $this->logoId,
            'sameAs'    => $this->sameAs,
            'searchUrl' => $this->searchUrl,
        ];
    }
}
