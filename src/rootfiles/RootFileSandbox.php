<?php

declare(strict_types=1);

namespace parallelogram\seo\rootfiles;

use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;

/**
 * Renders root-file bodies with a Twig environment of their own, in a strict
 * sandbox: only the tags, filters, functions and tests listed here, no
 * properties on objects, and one method, {@see EntryListInterface::entries()}.
 * None of Craft's Twig extensions are loaded, and output isn't escaped, since
 * the files are plain text.
 *
 * @api
 */
final readonly class RootFileSandbox
{
    public const array FILTERS = [
        'capitalize',
        'date',
        'default',
        'e',
        'escape',
        'first',
        'join',
        'last',
        'length',
        'lower',
        'replace',
        'slice',
        'trim',
        'upper',
    ];

    public const array FUNCTIONS = ['date', 'max', 'min', 'range'];

    public const array TAGS = ['for', 'if', 'set'];

    public const array TESTS = [
        'defined',
        'divisible by',
        'empty',
        'even',
        'iterable',
        'none',
        'null',
        'odd',
        'same as',
    ];

    private Environment $twig;

    public function __construct()
    {
        $this->twig = new Environment(new ArrayLoader(), ['autoescape' => false, 'cache' => false]);
        $this->twig->addExtension(new SandboxExtension(self::policy(), sandboxed: true));
    }

    public static function policy(): SecurityPolicy
    {
        $policy = new SecurityPolicy(
            self::TAGS,
            self::FILTERS,
            [EntryListInterface::class => ['entries']],
            [],
            self::FUNCTIONS,
            self::TESTS,
        );
        $policy->setStrict(true);

        return $policy;
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws Error When the body has a syntax error, uses something the sandbox doesn't allow, or fails while rendering.
     */
    public function render(string $body, array $variables): string
    {
        return $this->twig->createTemplate($body)->render($variables);
    }
}
