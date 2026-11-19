<?php

declare(strict_types=1);

namespace parallelogram\seo\tracking;

use function htmlspecialchars;
use function strtr;

use const ENT_QUOTES;

/**
 * Fills a vendor snippet's `__ID__` and `__NONCE__` placeholders.
 *
 * @internal
 */
final class SnippetTemplate
{
    /**
     * @param string $id An id that passed {@see Provider::isValidId()}, so it's safe in HTML and JavaScript strings.
     */
    public static function fill(string $snippet, string $id, string $nonce): string
    {
        $attribute = '' === $nonce ? '' : ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES) . '"';

        return strtr($snippet, ['__ID__' => $id, '__NONCE__' => $attribute]);
    }
}
