<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\profiles\Chains;

use function trim;

/**
 * Resolves an element's description: the one an editor typed, otherwise
 * the first in the profile's chain (or the site default). It then goes
 * through the site's description pattern.
 *
 * A description that came from a fallback, not the editor, is shortened to
 * the limit on a word boundary after its pattern, and so is the copy the
 * main entity uses. One an editor typed is used as typed.
 *
 * @api
 */
final readonly class Descriptions
{
    public function __construct(
        private PatternRendererInterface $patterns,
        private int $limit = 155,
    ) {}

    public function resolve(ElementInput $input): ResolvedDescription
    {
        $site  = $input->site;
        $typed = $input->overrides->texts->description;

        if (null !== $typed) {
            return new ResolvedDescription($this->patterned($input, $typed), $typed);
        }

        $chains   = $input->profile->chains ?? new Chains();
        $fallback = ChainResolver::text($chains->description, $input->source->fields, $site->defaults->description);

        return null === $fallback
            ? new ResolvedDescription()
            : new ResolvedDescription(
                Excerpt::of($this->patterned($input, $fallback), $this->limit),
                Excerpt::of($fallback, $this->limit),
            );
    }

    private function patterned(ElementInput $input, string $description): string
    {
        $text = trim($this->patterns->render($input->site->patterns->description, $input->source->element, [
            'description' => $description,
            'siteName'    => $input->site->siteName,
        ]));

        return '' === $text ? $description : $text;
    }
}
