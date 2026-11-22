<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use craft\elements\User;
use craft\fields\Link;
use Override;
use parallelogram\seo\craft\IndexPageLinks;
use parallelogram\seo\profiles\IndexPageReference;
use parallelogram\seo\test\Trait\MakesCpRequestsTrait;
use parallelogram\seo\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function str_contains;

/**
 * A profile's index page as Craft's own Link field: what it shows for each
 * stored shape, and what is stored from what it posts.
 *
 * @internal
 */
#[CoversClass(IndexPageLinks::class)]
#[UsesClass(IndexPageReference::class)]
#[Group('integration')]
#[Group('craft')]
final class IndexPageLinksTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private static function uidOf(mixed $user): string
    {
        return $user instanceof User ? (string) $user->uid : '';
    }

    #[Test]
    public function offersEntriesCategoriesAndAddresses(): void
    {
        $field = IndexPageLinks::field();

        static::assertSame(
            ['indexPage', ['entry', 'category', 'url'], ['url' => ['allowRootRelativeUrls' => true]]],
            [$field->handle, $field->types, $field->typeSettings],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersTheLinkFieldWithTheStoredPage(): void
    {
        $page = $this->makePage('Projects');
        $html = IndexPageLinks::inputHtml('{entry:' . (string) $page->uid . ':url}');

        static::assertSame(
            [true, true],
            [str_contains($html, 'name="indexPage[type]"'), str_contains($html, (string) $page->id)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsEachStoredShapeAsALinkValue(): void
    {
        $page = $this->makePage('Projects');
        $link = ['type' => 'entry', 'value' => '{entry:' . (int) $page->id . ':url}'];

        static::assertSame(
            [
                $link,
                $link,
                $link,
                ['type' => 'url', 'value' => '/projects'],
                ['type' => 'url', 'value' => '/shop'],
                ['type' => 'url', 'value' => 'https://example.com/shop'],
                null,
                null,
            ],
            [
                IndexPageLinks::fieldValue('{entry:' . (string) $page->uid . ':url}'),
                IndexPageLinks::fieldValue((string) $page->uid),
                IndexPageLinks::fieldValue('{entry:' . (int) $page->id . ':url}'),
                IndexPageLinks::fieldValue('projects'),
                IndexPageLinks::fieldValue('/shop'),
                IndexPageLinks::fieldValue('https://example.com/shop'),
                IndexPageLinks::fieldValue(''),
                IndexPageLinks::fieldValue('00000000-0000-4000-8000-000000000000'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsNothingForAnElementThatIsntAnEntryOrCategory(): void
    {
        $uid = self::uidOf(User::find()->status(null)->one());

        static::assertNull(IndexPageLinks::fieldValue("{user:{$uid}:url}"));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function storesWhatTheLinkFieldPosts(): void
    {
        $page  = $this->makePage('Projects');
        $field = IndexPageLinks::field();

        static::assertSame(
            ['{entry:' . (string) $page->uid . ':url}', '/shop', 'https://example.com/shop', '', ''],
            [
                IndexPageLinks::fromPost([
                    'type'  => 'entry',
                    'entry' => ['value' => '{entry:' . (int) $page->id . ':url}'],
                ]),
                IndexPageLinks::fromPost(['type' => 'url', 'url' => ['value' => '/shop']]),
                IndexPageLinks::fromPost($field->normalizeValue([
                    'type'  => 'url',
                    'value' => 'https://example.com/shop',
                ], element: null)),
                IndexPageLinks::fromPost(['type' => 'url', 'url' => ['value' => '']]),
                IndexPageLinks::fromPost(null),
            ],
        );
    }

    #[Test]
    public function usesCraftsLinkField(): void
    {
        static::assertInstanceOf(Link::class, IndexPageLinks::field());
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
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
