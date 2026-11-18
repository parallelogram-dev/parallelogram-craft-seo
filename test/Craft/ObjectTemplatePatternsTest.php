<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\web\View;
use parallelogram\seo\craft\ObjectTemplatePatterns;
use parallelogram\seo\test\TestAsset\Fake\FieldsElement;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function count;

/**
 * @internal
 */
#[CoversClass(ObjectTemplatePatterns::class)]
#[Group('integration')]
#[Group('craft')]
final class ObjectTemplatePatternsTest extends TestCase
{
    /**
     * @param list<string> $warnings
     */
    private static function patterns(array &$warnings): ObjectTemplatePatterns
    {
        $view = Craft::$app->getView();
        self::assertInstanceOf(View::class, $view);

        return new ObjectTemplatePatterns($view, static function (string $message) use (&$warnings): void {
            $warnings[] = $message;
        });
    }

    #[Test]
    public function givesNothingAndWarnsWhenAPatternIsBroken(): void
    {
        $warnings = [];
        $text     = self::patterns($warnings)->render('{% if %}', element: null, variables: []);

        static::assertSame(['', 1], [$text, count($warnings)]);
    }

    #[Test]
    public function readsTheElementAndPrefersTheVariables(): void
    {
        $warnings       = [];
        $element        = new FieldsElement();
        $element->slug  = 'nave';
        $element->title = 'Element title';

        static::assertSame(
            'Resolved title – nave | IF',
            self::patterns($warnings)->render('{title} – {slug} | {siteName}', $element, [
                'title'    => 'Resolved title',
                'siteName' => 'IF',
            ]),
        );
    }
}
