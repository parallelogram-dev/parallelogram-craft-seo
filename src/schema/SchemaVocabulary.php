<?php

declare(strict_types=1);

namespace parallelogram\seo\schema;

use parallelogram\seo\support\Read;

use function array_keys;
use function array_push;
use function array_shift;
use function file_get_contents;
use function in_array;
use function is_file;
use function json_decode;

/**
 * schema.org's types, for the profile editor's type picker: each with its
 * label, a one-line description and the family it's listed under, from the
 * compact vocabulary built by `scripts/build-schemaorg.mjs` (schema.org's
 * own release, CC BY-SA 3.0).
 *
 * @api
 */
final readonly class SchemaVocabulary
{
    /** Families the picker groups by, most specific first, as in the editor's script. */
    public const array FAMILIES = [
        'WebPage'       => 'Web pages',
        'LocalBusiness' => 'Local businesses',
        'Organization'  => 'Organisations',
        'Article'       => 'Articles',
        'CreativeWork'  => 'Creative works',
        'Product'       => 'Products',
        'Event'         => 'Events',
        'Place'         => 'Places',
        'Person'        => 'People',
        'Intangible'    => 'Intangibles',
        'Action'        => 'Actions',
    ];

    /**
     * @param array<string, array{label: string, parents: list<string>, comment: string}> $types
     */
    public function __construct(
        public string $version = '',
        public array $types = [],
    ) {}

    /**
     * Reads the compact vocabulary file; empty when it's missing or unreadable.
     */
    public static function fromFile(string $path): self
    {
        $data  = Read::array(is_file($path) ? json_decode((string) file_get_contents($path), associative: true) : null);
        $types = [];

        $list = Read::array($data['types'] ?? null);

        foreach (array_keys($list) as $name) {
            $type                  = Read::array($list[$name] ?? null);
            $types[(string) $name] = [
                'label'   => Read::string($type['label'] ?? null),
                'parents' => Read::strings($type['parents'] ?? null),
                'comment' => Read::string($type['comment'] ?? null),
            ];
        }

        return new self(Read::string($data['version'] ?? null), $types);
    }

    /**
     * The type and every type it descends from, nearest first.
     *
     * @return list<string>
     */
    public function ancestors(string $type): array
    {
        $seen  = [];
        $queue = [$type];

        while ([] !== $queue) {
            $next = array_shift($queue);

            if (in_array($next, $seen, strict: true)) {
                continue;
            }

            $seen[] = $next;
            array_push($queue, ...$this->types[$next]['parents'] ?? []);
        }

        return $seen;
    }

    public function family(string $type): string
    {
        $lineage = $this->ancestors($type);

        foreach (self::FAMILIES as $root => $label) {
            if (in_array($root, $lineage, strict: true)) {
                return $label;
            }
        }

        return 'Other';
    }
}
