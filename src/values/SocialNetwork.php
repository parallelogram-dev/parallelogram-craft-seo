<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use function in_array;
use function is_string;
use function parse_url;
use function preg_replace;
use function strtolower;

use const PHP_URL_HOST;

/**
 * The networks a social profile can be on, and how to recognise each from a
 * profile's address. The CP's script recognises them the same way
 * (`profiles.js`).
 *
 * @api
 */
enum SocialNetwork: string
{
    case Facebook  = 'facebook';
    case Instagram = 'instagram';
    case LinkedIn  = 'linkedin';
    case X         = 'x';
    case YouTube   = 'youtube';
    case TikTok    = 'tiktok';
    case Pinterest = 'pinterest';
    case Threads   = 'threads';
    case Bluesky   = 'bluesky';
    case Other     = 'other';

    /**
     * The network an address is on, or Other when it isn't one of these.
     */
    public static function detect(string $url): self
    {
        $host = parse_url($url, PHP_URL_HOST);
        $host = is_string($host)
            ? (string) preg_replace('/^(www|m|mobile)\./', replacement: '', subject: strtolower($host))
            : '';

        foreach (self::cases() as $network) {
            if (in_array($host, $network->hosts(), strict: true)) {
                return $network;
            }
        }

        return self::Other;
    }

    /**
     * The hosts a profile on this network lives on, without `www.`.
     *
     * @return list<string>
     */
    public function hosts(): array
    {
        return match ($this) {
            self::Facebook  => ['facebook.com', 'fb.com'],
            self::Instagram => ['instagram.com'],
            self::LinkedIn  => ['linkedin.com'],
            self::X         => ['x.com', 'twitter.com'],
            self::YouTube   => ['youtube.com', 'youtu.be'],
            self::TikTok    => ['tiktok.com'],
            self::Pinterest => ['pinterest.com', 'pinterest.com.au', 'pinterest.co.uk', 'pin.it'],
            self::Threads   => ['threads.net', 'threads.com'],
            self::Bluesky   => ['bsky.app'],
            default         => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Facebook  => 'Facebook',
            self::Instagram => 'Instagram',
            self::LinkedIn  => 'LinkedIn',
            self::X         => 'X (Twitter)',
            self::YouTube   => 'YouTube',
            self::TikTok    => 'TikTok',
            self::Pinterest => 'Pinterest',
            self::Threads   => 'Threads',
            self::Bluesky   => 'Bluesky',
            default         => 'Other',
        };
    }
}
