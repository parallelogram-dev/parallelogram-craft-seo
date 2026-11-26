<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use Override;
use parallelogram\seo\controllers\ProfilesController;
use parallelogram\seo\craft\AvailableTargets;
use parallelogram\seo\craft\ChosenImages;
use parallelogram\seo\craft\ProfileForms;
use parallelogram\seo\craft\ResolvedElements;
use parallelogram\seo\craft\SeoService;
use parallelogram\seo\craft\Services;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\ChangeFrequency;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileTarget;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\profiles\SitemapRules;
use parallelogram\seo\support\Read;
use parallelogram\seo\test\TestAsset\Factory\ProfileFactory;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function str_contains;

/**
 * @internal
 */
#[CoversClass(ProfilesController::class)]
#[CoversClass(ProfileForms::class)]
#[CoversClass(AvailableTargets::class)]
#[CoversClass(ChosenImages::class)]
#[CoversClass(ResolvedElements::class)]
#[CoversClass(SeoService::class)]
#[Group('integration')]
#[Group('craft')]
final class ProfilesControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private const string UID = 'a0c1d2e3-0000-4000-8000-000000000010';

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function provideBadSamples(): array
    {
        return [
            'no target'       => [['elementId' => '1']],
            'no such element' => [['target' => 'section:abc', 'elementId' => '999999']],
        ];
    }

    private static function pagesSectionUid(): string
    {
        return (string) Craft::$app->getEntries()->getSectionByHandle('pages')?->uid;
    }

    private static function shareTitle(mixed $response): mixed
    {
        return $response instanceof Response
            ? Read::array(Read::array($response->data)['share'] ?? null)['title'] ?? null
            : null;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesAProfile(): void
    {
        Services::profiles()->save(ProfileFactory::make(uid: self::UID));

        $this->post('p-seo/profiles/delete', ['id' => self::UID]);

        static::assertNull(Services::profiles()->all()->byUid(self::UID));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function editsAnExistingProfile(): void
    {
        Services::profiles()->save(ProfileFactory::make(
            uid: self::UID,
            key: new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
        ));

        static::assertStringContainsString(
            'Delete this profile?',
            $this->render($this->get('p-seo/profiles/edit', ['uid' => self::UID])),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsProfilesByWhatTheyApplyTo(): void
    {
        Services::profiles()->save(ProfileFactory::make(
            uid: self::UID,
            key: new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
        ));

        $index = $this->render($this->get('p-seo/profiles/index'));

        static::assertSame(
            [true, true],
            [
                str_contains($index, '>Pages</a>'),
                str_contains($index, '<span class="p-seo-pill p-seo-pill--cell">Section</span>'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function offersOnlyTargetsWithoutAProfileInTheNewProfileModal(): void
    {
        $before = $this->render($this->get('p-seo/profiles/index'));
        Services::profiles()->save(ProfileFactory::make(
            uid: self::UID,
            key: new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
        ));
        $after = $this->render($this->get('p-seo/profiles/index'));
        $value = 'value="section:' . self::pagesSectionUid() . '"';

        static::assertSame(
            [true, true, false],
            [
                str_contains($before, 'id="p-seo-new-profile"'),
                str_contains($before, $value),
                str_contains($after, $value),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesANewProfileWithoutATarget(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->get('p-seo/profiles/edit');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAProfileThatDoesNotExist(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->get('p-seo/profiles/edit', ['uid' => self::UID]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAProfileWithoutATarget(): void
    {
        $this->post('p-seo/profiles/save', ['id' => self::UID, 'target' => 'nonsense']);

        static::assertNull(Services::profiles()->all()->byUid(self::UID));
    }

    /**
     * @param array<string, string> $body
     *
     * @throws Throwable
     */
    #[Test]
    #[DataProvider('provideBadSamples')]
    public function refusesASampleWithoutATargetOrAnElement(array $body): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->post('p-seo/profiles/sample', $body);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesASecondProfileForTheSameTarget(): void
    {
        Services::profiles()->save(ProfileFactory::make(
            uid: self::UID,
            key: new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
        ));
        self::request()->setQueryParams(['target' => 'section:' . self::pagesSectionUid()]);

        $this->expectException(BadRequestHttpException::class);

        $this->get('p-seo/profiles/edit');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function returnsWhatAPageWouldGetFromAnUnsavedProfile(): void
    {
        $page       = $this->makePage();
        $page->slug = 'church-house';
        Craft::$app->getElements()->saveElement($page);

        static::assertSame(
            'church-house',
            self::shareTitle($this->post('p-seo/profiles/sample', [
                'id'        => self::UID,
                'target'    => 'section:' . self::pagesSectionUid(),
                'elementId' => (string) $page->id,
                'title'     => 'slug',
            ])),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesAProfileFromTheForm(): void
    {
        $this->post('p-seo/profiles/save', [
            'id'               => self::UID,
            'target'           => 'section:' . self::pagesSectionUid(),
            'title'            => 'seoTitle → title',
            'description'      => 'summary, default',
            'image'            => 'hero -> default',
            'schemaType'       => 'Article',
            'schemaProperties' => "author.name: authorName, \"IF Architecture\"\nwordCount: words",
            'indexPage'        => '/projects/',
            'sitemap'          => ['include' => '0', 'priority' => '0.6', 'changefreq' => 'weekly'],
        ]);

        static::assertEquals(
            new Profile(
                self::UID,
                new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
                new Chains(
                    new Chain(['seoTitle', 'title']),
                    new Chain(['summary', 'default']),
                    new Chain(['hero', 'default']),
                ),
                new SchemaMapping('Article', [
                    'author.name' => new Chain(['authorName', '"IF Architecture"']),
                    'wordCount'   => new Chain(['words']),
                ]),
                new Listing('projects', new SitemapRules(false, 0.6, ChangeFrequency::Weekly)),
            ),
            Services::profiles()->all()->byUid(self::UID),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesAProfileWithoutASchemaType(): void
    {
        $this->post('p-seo/profiles/save', ['id' => self::UID, 'target' => 'entryType:abc', 'schemaType' => '']);

        static::assertNull(Services::profiles()->all()->byUid(self::UID)?->schema);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesTheIndexPagePickedInTheLinkField(): void
    {
        $page = $this->makePage('Projects');

        $this->post('p-seo/profiles/save', [
            'id'        => self::UID,
            'target'    => 'section:' . self::pagesSectionUid(),
            'indexPage' => ['type' => 'entry', 'entry' => ['value' => '{entry:' . (int) $page->id . ':url}']],
        ]);

        static::assertSame(
            '{entry:' . (string) $page->uid . ':url}',
            Services::profiles()->all()->byUid(self::UID)?->listing->indexPage,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsAProfilesListing(): void
    {
        Services::profiles()->save(new Profile(
            self::UID,
            new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
            listing: new Listing('projects', new SitemapRules(true, 0.4, ChangeFrequency::Daily)),
        ));
        $edit = $this->render($this->get('p-seo/profiles/edit', ['uid' => self::UID]));

        static::assertSame(
            [true, true, true, true],
            [
                str_contains($edit, 'value="/projects"'),
                str_contains($edit, 'value="0.4"'),
                str_contains($edit, '<option value="1" selected>'),
                str_contains($edit, '<option value="daily" selected>'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsAProfilesSchemaTypeAndProperties(): void
    {
        Services::profiles()->save(new Profile(
            self::UID,
            new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
            schema: new SchemaMapping('Product', ['offers.price' => new Chain(['price', 'rrp'])]),
        ));
        $edit  = $this->render($this->get('p-seo/profiles/edit', ['uid' => self::UID]));
        $index = $this->render($this->get('p-seo/profiles/index'));

        static::assertSame(
            [true, true, true],
            [
                str_contains($edit, 'value="Product"'),
                str_contains($edit, 'offers.price: price → rrp'),
                str_contains($index, 'Product'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsTheImagesChosenForAProfile(): void
    {
        $image = $this->makeImage(filename: 'harbour.jpg');
        Services::profiles()->save(ProfileFactory::make(
            uid: self::UID,
            key: new ProfileKey(ProfileTarget::Section, self::pagesSectionUid()),
            chains: new Chains(image: new Chain([
                'hero',
                Chain::assetStep((string) $image->uid),
                Chain::assetStep('2c6d8f1e-4b3a-4c2d-9e8f-1a2b3c4d5e6f'),
            ])),
        ));

        $config = $this->render($this->get('p-seo/profiles/edit', ['uid' => self::UID]));

        $uid = (string) $image->uid;

        static::assertSame(
            [true, false],
            [
                str_contains($config, "\"{$uid}\":{\"uid\":\"{$uid}\",\"title\":\"Harbour\""),
                str_contains($config, '"2c6d8f1e-4b3a-4c2d-9e8f-1a2b3c4d5e6f":{'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function startsANewProfileForTheChosenTarget(): void
    {
        $this->makePage('Church House');
        self::request()->setQueryParams(['target' => 'section:' . self::pagesSectionUid()]);
        $edit = $this->render($this->get('p-seo/profiles/edit'));

        static::assertSame(
            [true, true, true],
            [
                str_contains($edit, '>Pages</h1>'),
                str_contains($edit, 'name="target" value="section:' . self::pagesSectionUid() . '"'),
                str_contains($edit, '"sample":{"id":'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setUpCpRequest();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        self::request()->setQueryParams([]);
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
