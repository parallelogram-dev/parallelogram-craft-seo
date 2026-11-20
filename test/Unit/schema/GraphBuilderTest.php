<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\schema;

use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\OpenGraph;
use parallelogram\seo\meta\Share;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\schema\Entity;
use parallelogram\seo\schema\GraphBuilder;
use parallelogram\seo\schema\GraphSite;
use parallelogram\seo\schema\Nodes;
use parallelogram\seo\schema\PageNodes;
use parallelogram\seo\schema\SchemaTypes;
use parallelogram\seo\schema\SiteNodes;
use parallelogram\seo\test\TestAsset\Factory\GraphFactory;
use parallelogram\seo\test\TestAsset\Fixture\ProductGraph;
use parallelogram\seo\test\Trait\ChecksGraphsTrait;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\OrganizationTypes;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SocialNetwork;
use parallelogram\seo\values\SocialProfile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_column;

/**
 * @internal
 */
#[CoversClass(GraphBuilder::class)]
#[CoversClass(SiteNodes::class)]
#[CoversClass(PageNodes::class)]
#[CoversClass(Nodes::class)]
#[CoversClass(GraphSite::class)]
#[CoversClass(Entity::class)]
#[CoversClass(Crumb::class)]
#[UsesClass(SchemaTypes::class)]
#[UsesClass(Identity::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(OrganizationTypes::class)]
#[UsesClass(Presence::class)]
#[UsesClass(SocialNetwork::class)]
#[UsesClass(SocialProfile::class)]
#[UsesClass(Meta::class)]
#[UsesClass(Links::class)]
#[UsesClass(OpenGraph::class)]
#[UsesClass(Share::class)]
#[UsesClass(SocialImage::class)]
#[Group('unit')]
final class GraphBuilderTest extends TestCase
{
    use ChecksGraphsTrait;

    private const string PAGE = GraphFactory::PAGE;

    /**
     * @return array<string, array{GraphSite, Meta, Entity|null}>
     */
    public static function provideGraphs(): array
    {
        $bare = new GraphSite('https://example.test', '', 'en');

        return [
            'a product'           => [GraphFactory::site(), GraphFactory::meta(), self::product()],
            'a plain page'        => [GraphFactory::site(), GraphFactory::meta(), null],
            'a page type'         => [GraphFactory::site(), GraphFactory::meta(), new Entity('AboutPage', 'About')],
            'an article, no name' => [$bare, GraphFactory::meta(), new Entity('Article', 'News')],
            'no URL'              => [GraphFactory::site(), GraphFactory::meta(url: null), self::product()],
            'the home page'       => [GraphFactory::site(), GraphFactory::meta(crumbs: []), null],
        ];
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private static function graph(Meta $meta, ?Entity $entity, ?GraphSite $site = null): array
    {
        return (new GraphBuilder($site ?? GraphFactory::site()))->build($meta, $entity);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function organizationOf(string $type): array
    {
        return self::graph(GraphFactory::meta(), entity: null, site: new GraphSite(
            GraphFactory::SITE,
            'IF Architecture',
            'en-AU',
            new Identity(
                $type,
                name: '{siteName} Pty Ltd',
                business: new Business(new Address(locality: 'Perth'), phone: '+61 8 9000 0000'),
            ),
        ))[0] ?? [];
    }

    private static function product(): Entity
    {
        return new Entity('Product', 'Church House', 'A church, now a home.', [
            'offers' => ['@type' => 'Offer', 'price' => '1200', 'priceCurrency' => 'AUD'],
        ]);
    }

    #[Test]
    public function buildsTheWholeGraphForAProduct(): void
    {
        static::assertSame(ProductGraph::expected(), self::graph(GraphFactory::meta(), self::product()));
    }

    #[Test]
    public function describesALocalBusinessesAddressAndHoursButNotAnOrganisations(): void
    {
        $local = self::organizationOf('ProfessionalService');
        $plain = self::organizationOf('Corporation');

        static::assertSame(
            [
                'IF Architecture Pty Ltd',
                ['@type' => 'PostalAddress', 'addressLocality' => 'Perth'],
                '+61 8 9000 0000',
                null,
            ],
            [
                $local['name'] ?? null,
                $local['address'] ?? null,
                $local['telephone'] ?? null,
                $plain['telephone'] ?? null,
            ],
        );
    }

    #[Test]
    public function givesArticlesAHeadlineAndThePublisher(): void
    {
        $primary = self::graph(GraphFactory::meta(), new Entity('BlogPosting', 'Church House opens'))[4] ?? [];

        static::assertSame(
            ['Church House opens', ['@id' => 'https://example.test/#organization']],
            [$primary['headline'] ?? null, $primary['publisher'] ?? null],
        );
    }

    #[Test]
    #[DataProvider('provideGraphs')]
    public function holdsTogether(GraphSite $site, Meta $meta, ?Entity $entity): void
    {
        static::assertSame([], self::graphProblems(self::graph($meta, $entity, $site)));
    }

    #[Test]
    public function leavesOutABreadcrumbForTheHomePage(): void
    {
        $graph = self::graph(GraphFactory::meta(crumbs: [new Crumb(
            'IF Architecture',
            GraphFactory::SITE,
        )]), entity: null);

        static::assertSame(['ProfessionalService', 'WebSite', 'WebPage'], array_column($graph, column_key: '@type'));
    }

    #[Test]
    public function leavesOutTheOrganizationWhenNothingNamesIt(): void
    {
        $site  = new GraphSite('https://example.test/', '', 'en');
        $graph = self::graph(GraphFactory::meta(), new Entity('NewsArticle', 'Church House opens'), $site);

        static::assertSame(
            [['WebSite', 'WebPage', 'BreadcrumbList', 'NewsArticle'], null],
            [array_column($graph, column_key: '@type'), $graph[3]['publisher'] ?? null],
        );
    }

    #[Test]
    public function namesTheOrganizationByItsIdentityWhenGiven(): void
    {
        $site = new GraphSite(
            GraphFactory::SITE,
            'IF Architecture',
            'en-AU',
            new Identity(name: 'IF Architecture Pty Ltd'),
        );

        static::assertSame(
            ['Organization', 'IF Architecture Pty Ltd', 'IF Architecture'],
            [
                self::graph(GraphFactory::meta(), entity: null, site: $site)[0]['@type'] ?? null,
                self::graph(GraphFactory::meta(), entity: null, site: $site)[0]['name'] ?? null,
                self::graph(GraphFactory::meta(), entity: null, site: $site)[1]['name'] ?? null,
            ],
        );
    }

    #[Test]
    public function onlyDescribesTheSiteWithoutAPageUrl(): void
    {
        static::assertSame(
            ['ProfessionalService', 'WebSite'],
            array_column(self::graph(GraphFactory::meta(url: null), self::product()), column_key: '@type'),
        );
    }

    #[Test]
    public function typesTheWebPageItselfForAPageType(): void
    {
        $graph = self::graph(GraphFactory::meta(), new Entity('CollectionPage', 'Projects', null, [
            'about' => 'Architecture',
        ]));

        static::assertSame(
            [
                '@type'              => 'CollectionPage',
                '@id'                => self::PAGE . '#webpage',
                'url'                => self::PAGE,
                'name'               => 'Church House | IF Architecture',
                'description'        => 'A church, now a home.',
                'inLanguage'         => 'en-AU',
                'isPartOf'           => ['@id' => 'https://example.test/#website'],
                'primaryImageOfPage' => [
                    '@type'  => 'ImageObject',
                    'url'    => 'https://example.test/church.jpg',
                    'width'  => 1200,
                    'height' => 630,
                ],
                'breadcrumb'         => ['@id' => self::PAGE . '#breadcrumb'],
                'about'              => 'Architecture',
            ],
            $graph[2] ?? null,
        );
    }

    #[Test]
    public function writesAnImageWithoutItsSizeWhenItIsUnknown(): void
    {
        static::assertSame(['@type' => 'ImageObject', 'url' => 'https://example.test/a.jpg'], Nodes::image(
            new SocialImage('https://example.test/a.jpg'),
        ));
    }
}
