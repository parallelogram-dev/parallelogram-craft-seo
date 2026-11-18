<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\twig;

use craft\base\ElementInterface;
use craft\elements\Asset;
use InvalidArgumentException;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaRenderer;
use parallelogram\seo\meta\OpenGraph;
use parallelogram\seo\meta\Share;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\twig\SeoExtension;
use parallelogram\seo\twig\SeoVariable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Loader\ArrayLoader;

/**
 * @internal
 */
#[CoversClass(SeoVariable::class)]
#[CoversClass(SeoExtension::class)]
#[UsesClass(TemplateOverrides::class)]
#[UsesClass(MetaRenderer::class)]
#[UsesClass(Meta::class)]
#[UsesClass(Links::class)]
#[UsesClass(OpenGraph::class)]
#[UsesClass(Share::class)]
#[Group('unit')]
final class SeoVariableTest extends TestCase
{
    /**
     * Echoes the template's title, or "Resolved", and records the element.
     */
    private static function variable(?ElementInterface &$seen = null): SeoVariable
    {
        return new SeoVariable(static function (?ElementInterface $element, TemplateOverrides $overrides) use (
            &$seen,
        ): Meta {
            $seen  = $element;
            $title = $overrides->text('title') ?? 'Resolved';

            return new Meta(
                $title,
                $overrides->text('description'),
                'index, follow',
                new Links(),
                new OpenGraph('website', '', 'en', new Share($title)),
            );
        });
    }

    /**
     * @throws LoaderError|RuntimeError|SyntaxError
     */
    #[Test]
    public function addsTheFunctionAndGlobalToTwig(): void
    {
        $twig = new Environment(new ArrayLoader(['page' => "{% do seo.set('title', 'Contact') %}{{ seo() }}"]));
        $twig->addExtension(new SeoExtension(self::variable()));

        static::assertStringStartsWith('<title>Contact</title>', $twig->render('page'));
    }

    #[Test]
    public function collectsSchemaNodesForLater(): void
    {
        $variable = self::variable();

        static::assertSame(['', [['@type' => 'Place']]], [
            $variable->schema(['@type' => 'Place']),
            $variable->schemaNodes(),
        ]);
    }

    #[Test]
    public function passesTheGivenElementOn(): void
    {
        $seen     = null;
        $element  = $this->createStub(ElementInterface::class);
        $variable = self::variable($seen);
        $variable->render($element);

        static::assertSame($element, $seen);
    }

    #[Test]
    public function refusesValuesThatAreNotTextOrAssets(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('seo.set() takes text, an asset or null.');

        self::variable()->set('title', [1]);
    }

    #[Test]
    public function setsManyValuesAtOnceAndTakesAssetsAsImages(): void
    {
        $asset     = $this->createStub(Asset::class);
        $asset->id = 12;
        $variable  = self::variable();

        static::assertSame('', $variable->set([
            'title'       => 'About',
            'description' => 'Who we are.',
            'image'       => $asset,
            'ogTitle'     => null,
        ]));
        static::assertSame(['About', 'Who we are.'], [$variable->meta()->title, $variable->meta()->description]);
    }
}
