<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function in_array;
use function strtolower;
use function strtr;
use function trim;

/**
 * Who publishes a site, for its JSON-LD Organization and WebSite nodes: the
 * organisation's schema.org type, its name, logo, profiles elsewhere and
 * site search ({@see Presence}), and, for a local business, its address,
 * phone, email and opening hours ({@see Business}).
 *
 * The name is a pattern: `{siteName}` is the site's name, so the default
 * names the organisation after the site, and `{siteName} Pty Ltd` adds to
 * it.
 *
 * @api
 */
final readonly class Identity
{
    public const string DEFAULT_NAME = '{siteName}';

    public const string DEFAULT_TYPE = 'Organization';

    public const string SEARCH_TERM = Presence::SEARCH_TERM;

    public function __construct(
        public string $type = self::DEFAULT_TYPE,
        public string $name = self::DEFAULT_NAME,
        public ?int $logoId = null,
        public Presence $presence = new Presence(),
        public Business $business = new Business(),
    ) {}

    /**
     * Reads identity values from a form, an export file or a database row.
     * A blank type or name falls back to the default, as does a type of
     * `none` (SEOmatic's word for an unset type, which imports carried
     * over); profiles may also be the `sameAs` list or text saved before
     * profiles had a network.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = trim(Read::string($data['type'] ?? null));
        $name = trim(Read::string($data['name'] ?? null));

        return new self(
            in_array(strtolower($type), ['', 'none'], strict: true) ? self::DEFAULT_TYPE : $type,
            '' === $name ? self::DEFAULT_NAME : $name,
            Read::int($data['logoId'] ?? null),
            Presence::fromArray($data),
            Business::fromArray(Read::array($data['business'] ?? null)),
        );
    }

    public function hasSearch(): bool
    {
        return $this->presence->hasSearch();
    }

    public function isLocalBusiness(): bool
    {
        return OrganizationTypes::isLocalBusiness($this->type);
    }

    /**
     * The organisation's name for a site: the name pattern with
     * `{siteName}` filled in, or blank when that leaves nothing.
     */
    public function organizationName(string $siteName): string
    {
        return trim(strtr($this->name, ['{siteName}' => $siteName]));
    }

    /**
     * @return list<string>
     */
    public function sameAs(): array
    {
        return $this->presence->sameAs();
    }

    /**
     * @return array{type: string, name: string, logoId: int|null, profiles: list<array{type: string, label: string, url: string}>, searchUrl: string, business: array{address: array{street: string, locality: string, region: string, postcode: string, country: string}, phone: string, email: string, hours: list<array{days: list<string>, opens: string, closes: string}>}}
     */
    public function toArray(): array
    {
        return [
            'type'     => $this->type,
            'name'     => $this->name,
            'logoId'   => $this->logoId,
            ...$this->presence->toArray(),
            'business' => $this->business->toArray(),
        ];
    }
}
