<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Craft;

use parallelogram\seo\test\Trait\RunsCraftCommandsTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use yii\console\ExitCode;

use function file_put_contents;
use function is_file;
use function str_contains;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * The `p-seo/values/export` and `import` commands, run as separate
 * processes against the test install. What they do is tested in
 * {@see ValuesPorterTest}; this checks they are wired up and report failure
 * with an exit code. Nothing here writes to the database: the import names
 * only a site that doesn't exist.
 *
 * @internal
 */
#[CoversNothing]
#[Group('integration')]
#[Group('craft')]
#[Group('slow')]
final class ValuesCommandProcessTest extends TestCase
{
    use RunsCraftCommandsTrait;

    /**
     * @throws RuntimeException
     */
    #[Test]
    public function exportsToAFileOrTheScreen(): void
    {
        $file = sys_get_temp_dir() . '/' . uniqid('p-seo-export-', more_entropy: true) . '.json';

        try {
            [$fileExit, $fileOutput] = self::execute("p-seo/values/export {$file}");
            [$screenExit, $screenOutput] = self::execute('p-seo/values/export');
            [$failExit] = self::execute('p-seo/values/export /nonexistent/dir/values.json');
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }

        static::assertSame(
            [0, "Exported SEO values to {$file}.\n", 0, true, ExitCode::CANTCREAT],
            [$fileExit, $fileOutput, $screenExit, str_contains($screenOutput, '"version": 1'), $failExit],
        );
    }

    /**
     * @throws RuntimeException
     */
    #[Test]
    public function importsAndReportsSitesThatDoNotExist(): void
    {
        $file = sys_get_temp_dir() . '/' . uniqid('p-seo-import-', more_entropy: true) . '.json';
        file_put_contents($file, data: '{"version": 1, "sites": {"elsewhere": {"siteName": "Nowhere"}}}');

        try {
            $imported = self::execute("p-seo/values/import {$file}");
            file_put_contents($file, data: '{"version": 2}');
            [$badExit] = self::execute("p-seo/values/import {$file}");
            [$missingExit] = self::execute('p-seo/values/import /nonexistent/values.json');
        } finally {
            unlink($file);
        }

        static::assertSame(
            [[0, "Imported SEO values. No such site here: elsewhere.\n", ''], ExitCode::DATAERR, ExitCode::NOINPUT],
            [$imported, $badExit, $missingExit],
        );
    }
}
