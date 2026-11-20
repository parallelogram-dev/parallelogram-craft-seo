<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Unit\meta;

use parallelogram\seo\meta\Alternate;
use parallelogram\seo\meta\CanonicalUrl;
use parallelogram\seo\meta\ElementFacts;
use parallelogram\seo\meta\Indexing;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\Meta;
use parallelogram\seo\meta\MetaBuilder;
use parallelogram\seo\meta\OpenGraph;
use parallelogram\seo\meta\OverrideValues;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\meta\ResolvedElement;
use parallelogram\seo\meta\Robots;
use parallelogram\seo\meta\Share;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\meta\TemplateOverrides;
use parallelogram\seo\meta\Texts;
use parallelogram\seo\schema\Crumb;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\TestAsset\Fake\UrlSocialImages;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\RegionConsent;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\values\Address;
use parallelogram\seo\values\Business;
use parallelogram\seo\values\Defaults;
use parallelogram\seo\values\Identity;
use parallelogram\seo\values\Patterns;
use parallelogram\seo\values\Presence;
use parallelogram\seo\values\SiteValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(MetaBuilder::class)]
#[CoversClass(Meta::class)]
#[CoversClass(OpenGraph::class)]
#[CoversClass(Share::class)]
#[CoversClass(PageContext::class)]
#[CoversClass(PageRequest::class)]
#[UsesClass(Alternate::class)]
#[UsesClass(CanonicalUrl::class)]
#[UsesClass(Indexing::class)]
#[UsesClass(Links::class)]
#[UsesClass(ElementFacts::class)]
#[UsesClass(Defaults::class)]
#[UsesClass(Identity::class)]
#[UsesClass(OverrideValues::class)]
#[UsesClass(ResolvedElement::class)]
#[UsesClass(Robots::class)]
#[CoversClass(SocialImage::class)]
#[UsesClass(TemplateOverrides::class)]
#[UsesClass(Texts::class)]
#[UsesClass(SiteValues::class)]
#[UsesClass(Patterns::class)]
#[UsesClass(Read::class)]
#[UsesClass(Crumb::class)]
#[UsesClass(Consent::class)]
#[UsesClass(RegionConsent::class)]
#[UsesClass(Tracking::class)]
#[UsesClass(Address::class)]
#[UsesClass(Business::class)]
#[UsesClass(Presence::class)]
#[Group('unit')]
final class MetaBuilderTest extends TestCase
{
    private static function build(
        ResolvedElement $element,
        PageContext $page,
        TemplateOverrides $template = new TemplateOverrides(),
    ): Meta {
        return (new MetaBuilder(new UrlSocialImages()))->build(
            $element,
            new SiteValues('IF Architecture'),
            $page,
            $template,
        );
    }

    private static function live(
        string $url = 'https://example.test/projects?page=2&utm_source=x',
        int $pageNum = 1,
    ): PageContext {
        return new PageContext(
            new PageRequest($url, ['page' => '2', 'utm_source' => 'x'], $pageNum),
            language: 'en-AU',
            live: true,
        );
    }

    #[Test]
    public function describesThePageForSharing(): void
    {
        $image = new SocialImage('https://example.test/hero.jpg');
        $meta  = self::build(new ResolvedElement('Projects | IF', 'All projects.', $image), self::live());

        static::assertEquals(
            new OpenGraph('website', 'IF Architecture', 'en_AU', new Share('Projects | IF', 'All projects.', $image)),
            $meta->openGraph,
        );
    }

    #[Test]
    public function keepsErrorPagesOutsideTheLiveEnvironmentFullyHidden(): void
    {
        $page = new PageContext(new PageRequest('https://staging.test/missing'), error: true);

        static::assertSame(Robots::NOT_LIVE, self::build(new ResolvedElement('Home'), $page)->robots);
    }

    #[Test]
    public function keepsOnlyAllowedParametersInTheCanonicalUrl(): void
    {
        $meta = self::build(
            new ResolvedElement('Projects', facts: new ElementFacts(new Links('https://example.test/projects'))),
            self::live(),
        );

        static::assertSame('https://example.test/projects?page=2', $meta->links->url);
    }

    #[Test]
    public function letsTemplatesSetEverything(): void
    {
        $template = new TemplateOverrides();
        $template->set('title', value: 'Template title');
        $template->set('description', value: 'Template description');
        $template->set('canonical', value: 'https://example.test/canonical');
        $template->set('robots', value: 'noindex');
        $template->set('ogType', value: 'article');
        $template->set('ogTitle', value: 'Shared title');
        $template->set('ogDescription', value: 'Shared description');
        $template->set('image', value: 'https://example.test/set.jpg');

        $meta = self::build(new ResolvedElement('Resolved', 'Resolved description'), self::live(), $template);

        static::assertEquals(
            new Meta(
                'Template title',
                'Template description',
                'noindex',
                new Links('https://example.test/canonical'),
                new OpenGraph('article', 'IF Architecture', 'en_AU', new Share(
                    'Shared title',
                    'Shared description',
                    new SocialImage('https://example.test/set.jpg'),
                )),
            ),
            $meta,
        );
    }

    #[Test]
    public function looksUpAnImageATemplateChoseByAsset(): void
    {
        $template = new TemplateOverrides();
        $template->set('image', value: 5);

        $meta = self::build(new ResolvedElement('Projects'), self::live(), $template);

        static::assertSame('https://example.test/5.jpg', $meta->openGraph->share->image?->url);
    }

    #[Test]
    public function makesLaterPagesCanonicalToThemselves(): void
    {
        $meta = self::build(
            new ResolvedElement('Projects', facts: new ElementFacts(new Links('https://example.test/projects'))),
            self::live('https://example.test/projects/p2', pageNum: 2),
        );

        static::assertSame('https://example.test/projects/p2?page=2', $meta->links->url);
    }

    #[Test]
    public function neverIndexesOrCanonicalisesAnErrorPage(): void
    {
        $template = new TemplateOverrides();
        $template->set('robots', value: 'index, follow');
        $page = new PageContext(new PageRequest('https://example.test/missing'), live: true, error: true);

        $meta = self::build(new ResolvedElement('Home'), $page, $template);

        static::assertSame([Robots::ERROR, null], [$meta->robots, $meta->links->url]);
    }

    #[Test]
    public function passesAlternatesThrough(): void
    {
        $alternates = [
            new Alternate('en-au', 'https://example.test/'),
            new Alternate('zh', 'https://example.test/zh/'),
        ];
        $meta = self::build(
            new ResolvedElement('Home', facts: new ElementFacts(new Links('https://example.test/', $alternates))),
            self::live(),
        );

        static::assertSame($alternates, $meta->links->alternates);
    }

    #[Test]
    public function passesTheBreadcrumbTrailThrough(): void
    {
        $crumbs = [new Crumb('IF', 'https://example.test/'), new Crumb('Projects', 'https://example.test/projects')];
        $meta   = self::build(
            new ResolvedElement(
                'Projects',
                facts: new ElementFacts(new Links('https://example.test/projects', [], $crumbs)),
            ),
            self::live(),
        );

        static::assertSame($crumbs, $meta->links->crumbs);
    }

    #[Test]
    public function preventsIndexingOutsideTheLiveEnvironment(): void
    {
        $template = new TemplateOverrides();
        $template->set('robots', value: 'index, follow');

        $meta = self::build(
            new ResolvedElement('Home'),
            new PageContext(new PageRequest('https://staging.test/')),
            $template,
        );

        static::assertSame(Robots::NOT_LIVE, $meta->robots);
    }

    #[Test]
    public function sharesATitleTheTemplateSet(): void
    {
        $template = new TemplateOverrides();
        $template->set('title', value: 'Set by the template');
        $element = new ResolvedElement('Church House | IF', facts: new ElementFacts(plainTitle: 'Church House'));

        static::assertSame(
            'Set by the template',
            self::build($element, self::live(), $template)->openGraph->share->title,
        );
    }

    #[Test]
    public function sharesTheTitleBeforeThePattern(): void
    {
        $element = new ResolvedElement('Church House | IF', facts: new ElementFacts(plainTitle: 'Church House'));

        static::assertSame('Church House', self::build($element, self::live())->openGraph->share->title);
    }

    #[Test]
    public function usesTheEditorsCanonicalSharingTextAndIndexing(): void
    {
        $overrides = new OverrideValues(
            new Texts(
                ogTitle: 'Editor share title',
                ogDescription: 'Editor share description',
            ),
            indexing: new Indexing(
                noindex: true,
                nofollow: true,
            ),
            canonical: 'https://example.test/original',
        );

        $meta = self::build(new ResolvedElement('Home', 'Description', overrides: $overrides), self::live());

        static::assertSame(
            ['https://example.test/original', 'noindex, nofollow', 'Editor share title', 'Editor share description'],
            [$meta->links->url, $meta->robots, $meta->openGraph->share->title, $meta->openGraph->share->description],
        );
    }

    #[Test]
    public function usesTheResolvedValuesByDefault(): void
    {
        $meta = self::build(new ResolvedElement('Home | IF', 'About us.'), self::live('https://example.test/'));

        static::assertSame(
            ['Home | IF', 'About us.', 'index, follow', 'https://example.test/?page=2', 'Home | IF', 'About us.'],
            [
                $meta->title,
                $meta->description,
                $meta->robots,
                $meta->links->url,
                $meta->openGraph->share->title,
                $meta->openGraph->share->description,
            ],
        );
    }
}
