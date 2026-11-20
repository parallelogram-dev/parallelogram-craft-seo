<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function preg_match;
use function str_starts_with;
use function trim;

/**
 * A kind of tracker a site can add: what the CP tells editors about it, how
 * its ID is checked, and its snippets. The built-in ones are in
 * {@see BuiltInTrackers}; modules add their own through
 * {@see \parallelogram\seo\Plugin::EVENT_REGISTER_TRACKER_TYPES}.
 *
 * For sites using ParallelogramJS, `name` must be the name of a
 * ParallelogramJS DeferTracker adapter.
 *
 * @api
 */
final readonly class TrackerType
{
    public function __construct(
        public string $name,
        public TrackerInfo $info,
        public TrackerRules $rules,
        public TrackerSnippets $snippets = new TrackerSnippets(),
    ) {}

    /**
     * @param array<string, string> $map
     */
    private static function byPrefix(array $map, string $id): ?string
    {
        foreach ($map as $prefix => $value) {
            if ('' === $prefix || str_starts_with($id, $prefix)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * The ID in what an editor pasted: the text itself when it's an ID, or
     * the ID found in a pasted snippet, or null when there's none.
     */
    public function extractId(string $pasted): ?string
    {
        $pasted = trim($pasted);

        if ($this->isValidId($pasted)) {
            return $pasted;
        }

        foreach ($this->rules->extract as $pattern) {
            $match = [];

            if (1 === preg_match("~{$pattern}~", $pasted, $match) && $this->isValidId($match[1] ?? '')) {
                return $match[1] ?? '';
            }
        }

        return null;
    }

    /**
     * The tracker's head snippet with its ID filled in, or blank when it has
     * none (Google's tags share one loader, {@see GoogleTagSnippet}).
     */
    public function headSnippet(string $id, string $nonce): string
    {
        return SnippetTemplate::fill(self::byPrefix($this->snippets->head, $id) ?? '', $id, $nonce);
    }

    /**
     * The DeferTracker config key the ID goes in.
     */
    public function idKey(string $id): string
    {
        return self::byPrefix($this->rules->idKeys, $id) ?? 'id';
    }

    /**
     * Whether the ID looks like one of this kind's, so a mistyped ID is
     * caught when it's saved rather than failing silently in browsers.
     */
    public function isValidId(string $id): bool
    {
        return 1 === preg_match("~^(?:{$this->rules->pattern})$~", $id);
    }

    /**
     * What the CP's script needs to show, check and extract IDs.
     *
     * @return array{name: string, label: string, group: string, groupLabel: string, placeholder: string, where: string, helpUrl: string, pattern: string, extract: list<string>, category: string|null, signal: bool}
     */
    public function toClient(): array
    {
        return [
            'name'        => $this->name,
            'label'       => $this->info->label,
            'group'       => $this->info->group->value,
            'groupLabel'  => $this->info->group->label(),
            'placeholder' => $this->info->placeholder,
            'where'       => $this->info->where,
            'helpUrl'     => $this->info->helpUrl,
            'pattern'     => $this->rules->pattern,
            'extract'     => $this->rules->extract,
            'category'    => $this->rules->category,
            'signal'      => null !== $this->rules->signal,
        ];
    }
}
