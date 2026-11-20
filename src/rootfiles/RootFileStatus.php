<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use function trim;

/**
 * Whether a root file is served on a site, in words editors understand, and
 * what its switch can do: a file is on with its default text or the site's
 * own, or off because the site emptied it or because it has no text yet.
 *
 * @api
 */
enum RootFileStatus: string
{
    case Default = 'default';
    case Custom  = 'custom';
    case Off     = 'off';
    case Empty   = 'empty';

    /**
     * @param string|null $saved The site's own text, or null when it has none.
     */
    public static function for(RootFile $file, ?string $saved): self
    {
        if (null === $saved) {
            return '' === trim($file->defaultBody) ? self::Empty : self::Default;
        }

        return '' === trim($saved) ? self::Off : self::Custom;
    }

    /**
     * Whether the switch can turn the file on: only a file with default text
     * to go back to; one without needs text written first.
     */
    public function canSwitchOn(RootFile $file): bool
    {
        return self::Off === $this && '' !== trim($file->defaultBody);
    }

    public function isOn(): bool
    {
        return self::Default === $this || self::Custom === $this;
    }

    public function label(): string
    {
        return match ($this) {
            self::Default => 'On, using the default text',
            self::Custom  => 'On, customised',
            self::Off     => 'Off',
            default       => 'Off: add text to switch it on',
        };
    }
}
