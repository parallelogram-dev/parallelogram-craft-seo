<?php

declare(strict_types=1);

namespace parallelogram\seo\console\controllers;

use craft\console\Controller;
use InvalidArgumentException;
use JsonException;
use parallelogram\seo\craft\Services;
use yii\console\ExitCode;

use function dirname;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function is_file;
use function is_writable;

/**
 * Moves site values between environments as JSON:
 *
 *     php craft p-seo/values/export values.json
 *     php craft p-seo/values/import values.json
 *
 * @internal
 */
final class ValuesController extends Controller
{
    /**
     * Writes every site's SEO values to a file, or to the screen without one.
     *
     * @throws JsonException
     */
    public function actionExport(?string $file = null): int
    {
        $json = Services::porter()->export();

        if (null === $file) {
            $this->stdout($json);

            return ExitCode::OK;
        }

        if (! is_writable(dirname($file))) {
            $this->stderr("Couldn't write {$file}.\n");

            return ExitCode::CANTCREAT;
        }

        file_put_contents($file, $json);

        $this->stdout("Exported SEO values to {$file}.\n");

        return ExitCode::OK;
    }

    /**
     * Saves the SEO values in an export file, matching sites by handle.
     */
    public function actionImport(string $file): int
    {
        $json = is_file($file) ? file_get_contents($file) : false;

        if (false === $json) {
            $this->stderr("Couldn't read {$file}.\n");

            return ExitCode::NOINPUT;
        }

        try {
            $skipped = Services::porter()->import($json);
        } catch (InvalidArgumentException $exception) {
            $this->stderr("{$exception->getMessage()}\n");

            return ExitCode::DATAERR;
        }

        $this->stdout(
            'Imported SEO values.'
                . ([] === $skipped ? '' : ' No such site here: ' . implode(', ', $skipped) . '.')
                . "\n",
        );

        return ExitCode::OK;
    }
}
