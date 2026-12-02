<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use Craft;
use craft\elements\Asset;
use craft\events\DefineAssetUrlEvent;
use Override;
use parallelogram\seo\craft\SocialImages;
use parallelogram\seo\meta\SocialImage;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;

use function str_contains;

/**
 * Sharing images, with Parallelogram Images (installed in the sandbox) and
 * with Craft transforms. The test volume's Placeholder field stands in for
 * an alt text field, so the stand-in alt text is a colour. The test volume has no public URLs, so transform
 * URLs come from an event handler, the way a CDN plugin would provide them.
 *
 * @internal
 */
#[CoversClass(SocialImages::class)]
#[Group('integration')]
#[Group('craft')]
final class SocialImagesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @var array<array-key, mixed>
     */
    private array $imagesSettings = [];

    /**
     * Gives transformed images a URL naming the transform's size.
     */
    public static function transformUrl(DefineAssetUrlEvent $event): void
    {
        $asset = $event->sender;

        if (null === $event->transform || ! $asset instanceof Asset) {
            return;
        }

        $event->url = "https://cdn.example.test/{$asset->filename}?transformed";
    }

    /**
     * Removes the `variants()` method Parallelogram Images adds, as if it
     * weren't installed.
     */
    public static function withoutVariants(Event $event): void
    {
        $asset = $event->sender;

        if (! $asset instanceof Asset) {
            return;
        }

        $asset->ensureBehaviors();
        $asset->detachBehavior('craftkit.method.variants');
    }

    private static function configureImages(): void
    {
        Craft::$app->getPlugins()
            ->getPlugin('p-images')
            ?->setSettings([
                'variantFilesystem' => 'testVariants',
                'variantPrefix'     => 'asset/variant',
                'sizeSets'          => [
                    'social' => [
                        'widths'  => [1200],
                        'sizes'   => '1200px',
                        'ratio'   => '1200:630',
                        'mode'    => 'crop',
                        'formats' => ['jpg'],
                    ],
                ],
            ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function fallsBackToATransformWhenImagesHasNoSuchSizeSet(): void
    {
        self::configureImages();
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'transformUrl']);
        $asset = $this->makeImage();

        static::assertEquals(
            new SocialImage('https://cdn.example.test/church.jpg?transformed', 1200, 630, null),
            (new SocialImages('missing'))->image((int) $asset->id),
        );
    }

    /**
     * An animated GIF cropped by Imagick is opened frame by frame, all at once,
     * which took 7 GB and got php-fpm killed, so no transform is ever asked for.
     *
     * @throws Throwable
     */
    #[Test]
    public function givesNothingForAGifAndNeverAsksForATransform(): void
    {
        self::configureImages();
        $transforms = 0;
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, static function (DefineAssetUrlEvent $event) use (
            &$transforms,
        ): void {
            if (null !== $event->transform) {
                ++$transforms;
            }
        });

        static::assertSame([null, 0], [
            (new SocialImages('social'))->image((int) $this->makeImage(filename: 'party.gif')->id),
            $transforms,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function givesNothingForAMissingAssetOrAFileThatIsNotAnImage(): void
    {
        static::assertSame([null, null], [
            (new SocialImages('social'))->image(999_999_999),
            (new SocialImages('social'))->image((int) $this->makeTextFile()->id),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function givesNothingForAnSvg(): void
    {
        self::configureImages();
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'transformUrl']);

        static::assertNull((new SocialImages('social'))->image((int) $this->makeSvg()->id));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function givesNothingWhenATransformHasNoUrl(): void
    {
        static::assertNull((new SocialImages('social'))->image((int) $this->makeImage()->id));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsAltTextFromTheAssetThenTheAltField(): void
    {
        self::configureImages();
        $own     = $this->withAlt($this->makeImage(), alt: 'A church, now a home', field: '#abcdef');
        $fielded = $this->withAlt($this->makeImage(), alt: null, field: '#336699');
        $empty   = $this->makeImage();

        static::assertSame(
            ['A church, now a home', '#336699', null, null, null],
            [
                (new SocialImages('social', altField: 'placeholder'))->image((int) $own->id)?->alt,
                (new SocialImages('social', altField: 'placeholder'))->image((int) $fielded->id)?->alt,
                (new SocialImages('social', altField: 'placeholder'))->image((int) $empty->id)?->alt,
                (new SocialImages('social', altField: 'notOnTheLayout'))->image((int) $fielded->id)?->alt,
                (new SocialImages('social'))->image((int) $fielded->id)?->alt,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesATransformWhileImagesIsOff(): void
    {
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'transformUrl']);

        static::assertSame(
            'https://cdn.example.test/church.jpg?transformed',
            (new SocialImages('social'))->image((int) $this->makeImage()->id)?->url,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesATransformWithoutImagesMethods(): void
    {
        self::configureImages();
        Event::on(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'transformUrl']);
        $asset = $this->makeImage();
        Event::on(Asset::class, Asset::EVENT_INIT, [self::class, 'withoutVariants']);

        try {
            $image = (new SocialImages('social'))->image((int) $asset->id);
        } finally {
            Event::off(Asset::class, Asset::EVENT_INIT, [self::class, 'withoutVariants']);
        }

        static::assertSame('https://cdn.example.test/church.jpg?transformed', $image?->url);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheImagesSocialVariant(): void
    {
        self::configureImages();
        $image = (new SocialImages('social'))->image((int) $this->makeImage()->id);

        static::assertSame(
            [true, false],
            [str_contains($image->url ?? '', '/asset/variant/'), str_contains($image->url ?? '', 'transformed')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->imagesSettings = Craft::$app->getPlugins()->getPlugin('p-images')?->getSettings()?->toArray() ?? [];
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Event::off(Asset::class, Asset::EVENT_DEFINE_URL, [self::class, 'transformUrl']);
        Craft::$app->getPlugins()->getPlugin('p-images')?->setSettings($this->imagesSettings);
        $this->tearDownCraft();
    }

    /**
     * Saves alt text on the asset and in the Placeholder field.
     *
     * @throws Throwable
     */
    private function withAlt(Asset $created, ?string $alt, string $field): Asset
    {
        $asset = Craft::$app->getAssets()->getAssetById((int) $created->id);
        static::assertInstanceOf(Asset::class, $asset);
        $asset->alt = $alt;
        $asset->setFieldValue('placeholder', $field);
        static::assertTrue(Craft::$app->getElements()->saveElement($asset));

        return $asset;
    }
}
