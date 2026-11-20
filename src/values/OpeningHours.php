<?php

declare(strict_types=1);

namespace parallelogram\seo\values;

use parallelogram\seo\support\Read;

use function array_keys;
use function implode;
use function preg_match;
use function sprintf;
use function trim;

/**
 * When a business is open on some days of the week, for its JSON-LD
 * `openingHoursSpecification`. Times are 24-hour `HH:MM`.
 *
 * @api
 */
final readonly class OpeningHours
{
    /**
     * @param list<string> $days Days from {@see Days::ALL}.
     */
    public function __construct(
        public array $days,
        public string $opens,
        public string $closes,
    ) {}

    /**
     * Reads a row, or null when it names no known day or a time isn't one.
     * Days may be a list, or text with days separated by commas; times may
     * leave out a leading zero, such as `9:00`.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $days = Days::from($data['days'] ?? null);

        $opens  = self::time(Read::string($data['opens'] ?? null));
        $closes = self::time(Read::string($data['closes'] ?? null));

        return [] === $days || null === $opens || null === $closes ? null : new self($days, $opens, $closes);
    }

    /**
     * Rows, as many as can be read.
     *
     * @return list<self>
     */
    public static function listFrom(mixed $value): array
    {
        $hours = [];
        $rows  = Read::array($value);

        foreach (array_keys($rows) as $key) {
            $read = self::fromArray(Read::array($rows[$key] ?? null));

            if (null === $read) {
                continue;
            }

            $hours[] = $read;
        }

        return $hours;
    }

    private static function time(string $time): ?string
    {
        $match = [];

        if (1 !== preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($time), $match)) {
            return null;
        }

        return sprintf('%02d:%s', (int) ($match[1] ?? 0), $match[2] ?? '00');
    }

    /**
     * @return array{days: list<string>, opens: string, closes: string}
     */
    public function toArray(): array
    {
        return ['days' => $this->days, 'opens' => $this->opens, 'closes' => $this->closes];
    }

    /**
     * The row the CP's repeater shows: days as comma-separated text.
     *
     * @return array{days: string, opens: string, closes: string}
     */
    public function toRow(): array
    {
        return ['days' => implode(',', $this->days), 'opens' => $this->opens, 'closes' => $this->closes];
    }

    /**
     * @return array{'@type': string, dayOfWeek: list<string>, opens: string, closes: string}
     */
    public function toSchema(): array
    {
        return [
            '@type'     => 'OpeningHoursSpecification',
            'dayOfWeek' => $this->days,
            'opens'     => $this->opens,
            'closes'    => $this->closes,
        ];
    }
}
