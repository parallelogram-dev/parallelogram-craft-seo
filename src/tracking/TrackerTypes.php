<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

/**
 * Every kind of tracker a site can add: the built-in ones and any that
 * modules register, by name. A module's type with a built-in name replaces
 * the built-in one.
 *
 * @api
 */
final readonly class TrackerTypes
{
    /**
     * @param array<string, TrackerType> $types By name.
     */
    public function __construct(
        private array $types,
    ) {}

    public static function builtIn(): self
    {
        return self::of(BuiltInTrackers::all());
    }

    /**
     * @param list<TrackerType> $types
     */
    public static function of(array $types): self
    {
        $byName = [];

        foreach ($types as $type) {
            $byName[$type->name] = $type;
        }

        return new self($byName);
    }

    /**
     * @return list<TrackerType>
     */
    public function all(): array
    {
        $types = [];

        foreach ($this->types as $type) {
            $types[] = $type;
        }

        return $types;
    }

    public function get(string $name): ?TrackerType
    {
        return $this->types[$name] ?? null;
    }

    /**
     * What the CP's script needs about each type.
     *
     * @return list<array<string, mixed>>
     */
    public function toClient(): array
    {
        $client = [];

        foreach ($this->types as $type) {
            $client[] = $type->toClient();
        }

        return $client;
    }

    /**
     * These types and some more; a type with an existing name replaces it.
     *
     * @param list<TrackerType> $types
     */
    public function with(array $types): self
    {
        return self::of([...$this->all(), ...$types]);
    }
}
