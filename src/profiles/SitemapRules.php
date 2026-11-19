<?php

declare(strict_types=1);

namespace parallelogram\seo\profiles;

use parallelogram\seo\support\Read;

use function is_bool;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function max;
use function min;
use function round;

/**
 * Whether a profile's pages are listed in the sitemap, and the priority and
 * change frequency they're listed with. Anything left unset (null) falls
 * back to a less specific profile, then to the default: listed, with no
 * priority or change frequency (search engines ignore both anyway).
 *
 * @api
 */
final readonly class SitemapRules
{
    public function __construct(
        public ?bool $include = null,
        public ?float $priority = null,
        public ?ChangeFrequency $changeFrequency = null,
    ) {}

    /**
     * Reads rules from project config or a form. A priority is kept between
     * 0 and 1, to one decimal place.
     */
    public static function fromConfig(mixed $config): self
    {
        $values = Read::array($config);

        return new self(
            self::flag($values['include'] ?? null),
            self::priority($values['priority'] ?? null),
            ChangeFrequency::tryFrom(Read::string($values['changefreq'] ?? null)),
        );
    }

    private static function flag(mixed $value): ?bool
    {
        return match (true) {
            is_bool($value)                => $value,
            '1' === $value || 1 === $value => true,
            '0' === $value || 0 === $value => false,
            default                        => null,
        };
    }

    private static function priority(mixed $value): ?float
    {
        if (is_string($value) && is_numeric($value)) {
            $value = (float) $value;
        }

        return is_float($value) || is_int($value) ? round(max(0.0, min(1.0, (float) $value)), precision: 1) : null;
    }

    public function listed(): bool
    {
        return false !== $this->include;
    }

    /**
     * These rules, with anything unset taken from the fallback.
     */
    public function or(self $fallback): self
    {
        return new self(
            $this->include ?? $fallback->include,
            $this->priority ?? $fallback->priority,
            $this->changeFrequency ?? $fallback->changeFrequency,
        );
    }

    /**
     * @return array{include: bool|null, priority: float|null, changefreq: string|null}
     */
    public function toConfig(): array
    {
        return [
            'include'    => $this->include,
            'priority'   => $this->priority,
            'changefreq' => $this->changeFrequency?->value,
        ];
    }
}
