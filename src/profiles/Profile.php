<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\seo\support\Read;

/**
 * How to find an element's title, description and image (the fallback
 * chains), what its main schema.org entity is, and where it's listed (its
 * index page and sitemap rules), for one section, entry type, category
 * group or product type.
 *
 * Profiles are stored in project config, so they deploy with the code.
 *
 * @api
 */
final readonly class Profile
{
    public function __construct(
        public string $uid,
        public ProfileKey $key,
        public Chains $chains = new Chains(),
        public ?SchemaMapping $schema = null,
        public Listing $listing = new Listing(),
    ) {}

    /**
     * Reads a profile from its project config entry. Null when the entry
     * doesn't say what it applies to.
     *
     * @param array<array-key, mixed> $config
     */
    public static function fromConfig(string $uid, array $config): ?self
    {
        $target    = ProfileTarget::tryFrom(Read::string($config['target'] ?? null));
        $targetUid = Read::string($config['targetUid'] ?? null);

        if (null === $target || '' === $targetUid) {
            return null;
        }

        return new self(
            $uid,
            new ProfileKey($target, $targetUid),
            new Chains(
                Chain::from($config['title'] ?? null),
                Chain::from($config['description'] ?? null),
                Chain::from($config['image'] ?? null),
            ),
            SchemaMapping::from(Read::string($config['schemaType'] ?? null), $config['schemaProperties'] ?? null),
            Listing::fromConfig($config),
        );
    }

    /**
     * @return array{target: string, targetUid: string, title: list<string>, description: list<string>, image: list<string>, schemaType: string|null, schemaProperties: array<string, list<string>>, indexPage: string, sitemap: array{include: bool|null, priority: float|null, changefreq: string|null}}
     */
    public function toConfig(): array
    {
        return [
            'target'           => $this->key->target->value,
            'targetUid'        => $this->key->uid,
            'title'            => $this->chains->title->steps,
            'description'      => $this->chains->description->steps,
            'image'            => $this->chains->image->steps,
            'schemaType'       => $this->schema?->type,
            'schemaProperties' => $this->schema?->toConfig() ?? [],
            'indexPage'        => $this->listing->indexPage,
            'sitemap'          => $this->listing->sitemap->toConfig(),
        ];
    }
}
