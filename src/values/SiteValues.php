<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

/**
 * The SEO values editors manage for one site. They're stored in the
 * database, so they stay editable on production.
 *
 * @api
 */
final readonly class SiteValues
{
    /**
     * @param array<string, string> $tracking Tracking IDs by provider handle.
     */
    public function __construct(
        public string $siteName = '',
        public string $defaultDescription = '',
        public ?int $defaultImageId = null,
        public Patterns $patterns = new Patterns(),
        public array $tracking = [],
    ) {}

    /**
     * Reads values from a form, an export file or a database row, ignoring
     * anything that isn't the right type.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            Read::string($data['siteName'] ?? null),
            Read::string($data['defaultDescription'] ?? null),
            Read::int($data['defaultImageId'] ?? null),
            new Patterns(
                Read::string($data['titlePattern'] ?? null, default: Patterns::DEFAULT_TITLE),
                Read::string($data['descriptionPattern'] ?? null, default: Patterns::DEFAULT_DESCRIPTION),
            ),
            Read::map($data['tracking'] ?? null),
        );
    }

    /**
     * @return array{siteName: string, defaultDescription: string, defaultImageId: int|null, titlePattern: string, descriptionPattern: string, tracking: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'siteName'           => $this->siteName,
            'defaultDescription' => $this->defaultDescription,
            'defaultImageId'     => $this->defaultImageId,
            'titlePattern'       => $this->patterns->title,
            'descriptionPattern' => $this->patterns->description,
            'tracking'           => $this->tracking,
        ];
    }
}
