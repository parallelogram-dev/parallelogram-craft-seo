<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Tracking;

/**
 * The SEO values editors manage for one site. They're stored in the
 * database, so they stay editable on production.
 *
 * @api
 */
final readonly class SiteValues
{
    public function __construct(
        public string $siteName = '',
        public Defaults $defaults = new Defaults(),
        public Patterns $patterns = new Patterns(),
        public Identity $identity = new Identity(),
        public Tracking $tracking = new Tracking(),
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
            new Defaults(Read::string($data['defaultDescription'] ?? null), Read::int($data['defaultImageId'] ?? null)),
            new Patterns(
                Read::string($data['titlePattern'] ?? null, default: Patterns::DEFAULT_TITLE),
                Read::string($data['descriptionPattern'] ?? null, default: Patterns::DEFAULT_DESCRIPTION),
            ),
            Identity::fromArray(Read::array($data['identity'] ?? null)),
            Tracking::fromArray(Read::array($data['tracking'] ?? null)),
        );
    }

    /**
     * @return array{siteName: string, defaultDescription: string, defaultImageId: int|null, titlePattern: string, descriptionPattern: string, identity: array{type: string, name: string, logoId: int|null, sameAs: list<string>, searchUrl: string}, tracking: array{ids: array<string, string>, useParallelogramJs: bool, consent: array{enabled: bool, states: array<string, string>, waitForUpdate: int, regions: list<array{regions: list<string>, states: array<string, string>}>}}}
     */
    public function toArray(): array
    {
        return [
            'siteName'           => $this->siteName,
            'defaultDescription' => $this->defaults->description,
            'defaultImageId'     => $this->defaults->imageId,
            'titlePattern'       => $this->patterns->title,
            'descriptionPattern' => $this->patterns->description,
            'identity'           => $this->identity->toArray(),
            'tracking'           => $this->tracking->toArray(),
        ];
    }

    /**
     * These values with different tracking, for the tracking page, which
     * saves nothing else.
     */
    public function withTracking(Tracking $tracking): self
    {
        return new self($this->siteName, $this->defaults, $this->patterns, $this->identity, $tracking);
    }
}
