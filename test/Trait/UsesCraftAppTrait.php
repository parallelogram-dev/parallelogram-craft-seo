<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Trait;

use Craft;
use craft\elements\Asset;
use craft\elements\Entry;
use craft\helpers\FileHelper;
use parallelogram\seo\craft\ProfileConfig;
use parallelogram\seo\Plugin;
use Throwable;
use yii\base\ErrorException;
use yii\base\Exception;
use yii\db\Transaction;

use function file_put_contents;
use function imagecreatetruecolor;
use function imagejpeg;
use function implode;
use function is_dir;
use function sys_get_temp_dir;
use function uniqid;

/**
 * For tests that run inside the booted sandbox site: each test runs in a
 * database transaction that's rolled back, gets the plugin's original
 * settings back, and leaves no profiles in project config, nothing in the
 * data cache and no files in the test volume.
 *
 * Call {@see setUpCraft()} from setUp() and {@see tearDownCraft()} from tearDown().
 *
 * @internal
 */
trait UsesCraftAppTrait
{
    private ?Transaction $craftTransaction = null;

    /**
     * @var array<array-key, mixed>
     */
    private array $originalSettings = [];

    /**
     * Saves a JPEG of the given size into the test volume.
     *
     * @throws Exception When the asset can't be saved.
     * @throws Throwable
     */
    protected function makeImage(int $width = 1600, int $height = 900, string $filename = 'church.jpg'): Asset
    {
        $path  = sys_get_temp_dir() . '/' . uniqid('p-seo-', more_entropy: true) . '.jpg';
        $image = imagecreatetruecolor($width, $height);

        if (false === $image) {
            throw new Exception('GD could not make a test image.');
        }

        imagejpeg($image, $path);

        return $this->saveFile($path, $filename);
    }

    /**
     * Saves an entry in the sandbox's Pages section.
     *
     * @throws Exception When the entry can't be saved.
     * @throws Throwable
     */
    protected function makePage(string $title = 'Church House'): Entry
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages') ?? throw new Exception(
            'The sandbox has no Pages section.',
        );
        $entry = new Entry();

        $entry->sectionId = $section->id;
        $entry->typeId    = (int) ($section->getEntryTypes()[0]->id ?? 0);
        $entry->title     = $title;

        if (! Craft::$app->getElements()->saveElement($entry)) {
            throw new Exception('The test entry could not be saved: ' . implode(' ', $entry->getFirstErrors()));
        }

        return $entry;
    }

    /**
     * Saves an SVG, which social networks can't show as a sharing image.
     *
     * @throws Exception
     * @throws Throwable
     */
    protected function makeSvg(): Asset
    {
        $path = sys_get_temp_dir() . '/' . uniqid('p-seo-', more_entropy: true) . '.svg';
        file_put_contents(
            $path,
            data: '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="200"><rect width="400" height="200"/></svg>',
        );

        return $this->saveFile($path, filename: 'logo.svg');
    }

    /**
     * Saves a text file into the test volume.
     *
     * @throws Exception When the asset can't be saved.
     * @throws Throwable
     */
    protected function makeTextFile(): Asset
    {
        $path = sys_get_temp_dir() . '/' . uniqid('p-seo-', more_entropy: true) . '.txt';
        file_put_contents($path, data: 'Notes');

        return $this->saveFile($path, filename: 'notes.txt');
    }

    /**
     * @throws Exception When the plugin isn't installed in the test site.
     */
    protected function plugin(): Plugin
    {
        return Plugin::getInstance() ?? throw new Exception('Parallelogram SEO is not installed in the test site.');
    }

    /**
     * @throws Exception
     */
    protected function setUpCraft(): void
    {
        $this->craftTransaction = Craft::$app->getDb()->beginTransaction();
        $this->originalSettings = $this->plugin()->getSettings()->toArray();
    }

    /**
     * @throws ErrorException|Exception|Throwable
     */
    protected function tearDownCraft(): void
    {
        Craft::$app->getProjectConfig()->remove(ProfileConfig::ROOT);
        $this->craftTransaction?->rollBack();
        $this->plugin()->setSettings($this->originalSettings);
        Craft::$app->getCache()?->flush();

        $folder = Craft::getAlias('@storage/test-images');

        if (is_dir($folder)) {
            FileHelper::clearDirectory($folder);
        }
    }

    /**
     * @throws Exception When the asset can't be saved.
     * @throws Throwable
     */
    private function saveFile(string $path, string $filename): Asset
    {
        $volume = Craft::$app->getVolumes()->getVolumeByHandle('testImages') ?? throw new Exception(
            'The sandbox has no testImages volume.',
        );
        $asset = new Asset();

        $asset->tempFilePath = $path;
        $asset->newFolderId  = null === $volume->id
            ? null
            : Craft::$app->getAssets()->getRootFolderByVolumeId($volume->id)?->id;
        $asset->volumeId               = $volume->id;
        $asset->avoidFilenameConflicts = true;
        $asset->setFilename($filename);
        $asset->setScenario(Asset::SCENARIO_CREATE);

        if (! Craft::$app->getElements()->saveElement($asset)) {
            throw new Exception('The test asset could not be saved: ' . implode(' ', $asset->getFirstErrors()));
        }

        return $asset;
    }
}
