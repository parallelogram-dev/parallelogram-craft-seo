<?php

declare(strict_types=1);

namespace parallelogram\seo\meta;

use parallelogram\seo\profiles\Chain;

use function in_array;
use function preg_replace;
use function trim;

/**
 * Walks a fallback chain and returns the first step that gives a value.
 *
 * @api
 */
final class ChainResolver
{
    public static function assetId(Chain $chain, FieldReaderInterface $fields, ?int $default): ?int
    {
        foreach ($chain->steps as $step) {
            $id = Chain::DEFAULT === $step ? $default : $fields->assetId($step);

            if (null !== $id) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Every asset the chain finds, in chain order and without repeats, so a
     * caller can pass over ones it can't use.
     *
     * @return list<int>
     */
    public static function assetIds(Chain $chain, FieldReaderInterface $fields, ?int $default): array
    {
        $ids = [];

        foreach ($chain->steps as $step) {
            $id = Chain::DEFAULT === $step ? $default : $fields->assetId($step);

            if (null !== $id && ! in_array($id, $ids, strict: true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * The first non-blank text, with runs of whitespace collapsed.
     */
    public static function text(Chain $chain, FieldReaderInterface $fields, ?string $default): ?string
    {
        foreach ($chain->steps as $step) {
            $text = trim((string) preg_replace(
                '/\s+/u',
                replacement: ' ',
                subject: (Chain::DEFAULT === $step ? $default : $fields->text($step)) ?? '',
            ));

            if ('' !== $text) {
                return $text;
            }
        }

        return null;
    }
}
