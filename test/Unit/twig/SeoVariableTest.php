<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\twig;

use craft\base\ElementInterface;
use craft\elements\Asset;
use InvalidArgumentException;
use JsonException;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaRenderer;
use parallelogram\seo\meta\OpenGraph;
use parallelogram\seo\meta\Page;
use parallelogram\seo\meta\Share;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\schema\SchemaRenderer;
use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\BuiltInTrackers;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\ConsentGate;
use parallelogram\seo\tracking\ConsentSignal;
use parallelogram\seo\tracking\GoogleTagSnippet;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\SnippetTemplate;
use parallelogram\seo\tracking\Tracker;
use parallelogram\seo\tracking\TrackerGroup;
use parallelogram\seo\tracking\TrackerInfo;
use parallelogram\seo\tracking\TrackerRules;
use parallelogram\seo\tracking\TrackerSnippets;
use parallelogram\seo\tracking\TrackerType;
use parallelogram\seo\tracking\TrackingOutput;
use parallelogram\seo\tracking\TrackingRenderer;
use parallelogram\seo\tracking\VendorSnippets;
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

use function str_contains;
use function str_ends_with;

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
#[CoversClass(Page::class)]
#[UsesClass(SchemaRenderer::class)]
#[UsesClass(BuiltInTrackers::class)]
#[UsesClass(ConsentSignal::class)]
#[UsesClass(TrackerGroup::class)]
#[UsesClass(TrackerInfo::class)]
#[UsesClass(TrackerRules::class)]
#[UsesClass(TrackerSnippets::class)]
#[UsesClass(TrackerType::class)]
#[UsesClass(TrackingOutput::class)]
#[UsesClass(TrackingRenderer::class)]
#[UsesClass(Consent::class)]
#[UsesClass(Provider::class)]
#[UsesClass(Tracker::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Read::class)]
#[UsesClass(ConsentGate::class)]
#[UsesClass(GoogleTagSnippet::class)]
#[UsesClass(SnippetTemplate::class)]
#[UsesClass(VendorSnippets::class)]
#[Group('unit')]
final class SeoVariableTest extends TestCase
{
    /**
     * Echoes the template's title, or "Resolved", and its schema nodes as
     * the graph, and records the element. Tracking is the given one, or none,
     * as outside the live environment.
     */
    private static function variable(?ElementInterface &$seen = null, ?TrackingOutput $tracking = null): SeoVariable
    {
        return new SeoVariable(
            static function (
                ?ElementInterface $element,
                TemplateOverrides $overrides,
                array $nodes,
            ) use (&$seen): Page {
                $seen  = $element;
                $title = $overrides->text('title') ?? 'Resolved';

                return new Page(
                    new Meta(
                        $title,
                        $overrides->text('description'),
                        'index, follow',
                        new Links(),
                        new OpenGraph('website', '', 'en', new Share($title)),
                    ),
                    $nodes,
                );
            },
            static fn(): ?TrackingOutput => $tracking,
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function addsConsentDefaultsToTheHeadWithTheNonce(): void
    {
        $output = new TrackingOutput(
            [new Tracker(Provider::Ga4->type(), 'G-ABC123')],
            new Consent(enabled: true),
        );
        $variable = self::variable(tracking: $output);

        static::assertSame(['', true], [
            $variable->nonce('abc123'),
            str_ends_with(
                $variable->render(),
                TrackingRenderer::head($output, nonce: 'abc123'),
            ),
        ]);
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

    /**
     * @throws JsonException
     */
    #[Test]
    public function leavesTrackingOutWhereThereIsNone(): void
    {
        $variable = self::variable();

        static::assertSame(['', false], [
            (string) $variable->trackingBody(),
            str_contains($variable->render(), 'gtag'),
        ]);
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function outputsTrackingBlocksForTheBodyWithParallelogramJs(): void
    {
        $variable = self::variable(tracking: new TrackingOutput([new Tracker(
            Provider::Clarity->type(),
            'abcd1234',
        )], useParallelogramJs: true));

        static::assertSame(
            '<script type="application/json" data-defer-tracker="clarity">{"id":"abcd1234"}</script>',
            (string) $variable->trackingBody(),
        );
    }

    #[Test]
    public function passesSchemaNodesToTheGraph(): void
    {
        $variable = self::variable();

        static::assertSame(['', [['@type' => 'Place']]], [
            $variable->schema(['@type' => 'Place']),
            $variable->page()->graph,
        ]);
    }

    /**
     * @throws JsonException
     */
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

    /**
     * @throws JsonException
     */
    #[Test]
    public function rendersTheGraphAfterTheMetaTags(): void
    {
        $variable = self::variable();
        $variable->schema(['@type' => 'Place', 'name' => 'Church House']);

        static::assertStringEndsWith(
            '<script type="application/ld+json">{"@context":"https://schema.org","@graph":[{"@type":"Place","name":"Church House"}]}</script>'
                . "\n",
            $variable->render(),
        );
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
