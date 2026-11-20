<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function preg_match;
use function str_starts_with;
use function trim;

/**
 * One of the organisation's profiles elsewhere: the network it's on, a label
 * for other kinds of profile, and its address. Profiles become JSON-LD
 * `sameAs` links.
 *
 * @api
 */
final readonly class SocialProfile
{
    public function __construct(
        public SocialNetwork $network,
        public string $url,
        public string $label = '',
    ) {}

    /**
     * Reads a profile from a form row, an export file or a database row, or
     * null when it has no address. A missing or unknown network is worked
     * out from the address.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $url = trim(Read::string($data['url'] ?? null));

        if ('' === $url) {
            return null;
        }

        return new self(
            SocialNetwork::tryFrom(Read::string($data['type'] ?? null)) ?? SocialNetwork::detect($url),
            $url,
            trim(Read::string($data['label'] ?? null)),
        );
    }

    /**
     * Whether the address is a full https:// (or http://) web address.
     */
    public function hasValidUrl(): bool
    {
        return 1 === preg_match('#^https?://[^\s/$.?\#][^\s]*$#i', $this->url);
    }

    /**
     * Whether the address is on a different network than the one chosen,
     * e.g. a Facebook address saved as Instagram. Other matches anything.
     */
    public function isMismatched(): bool
    {
        $detected = SocialNetwork::detect($this->url);

        return SocialNetwork::Other !== $this->network && $detected !== $this->network;
    }

    /**
     * @return array{type: string, label: string, url: string}
     */
    public function toArray(): array
    {
        return ['type' => $this->network->value, 'label' => $this->label, 'url' => $this->url];
    }

    /**
     * The handle in an X profile's address, such as `@ifarchitecture`, for
     * `twitter:site`, or blank for other networks.
     */
    public function xHandle(): string
    {
        $match = [];

        if (
            SocialNetwork::X !== $this->network
            || 1 !== preg_match('#^https?://[^/]+/@?([A-Za-z0-9_]{1,15})(?:[/?\#]|$)#', $this->url, $match)
        ) {
            return '';
        }

        $handle = $match[1] ?? '';

        return str_starts_with($handle, 'intent') ? '' : "@{$handle}";
    }
}
