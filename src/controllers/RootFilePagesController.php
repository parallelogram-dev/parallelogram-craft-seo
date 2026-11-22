<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\web\Controller;
use parallelogram\seo\craft\DbRootFileBodies;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\Plugin;
use parallelogram\seo\rootfiles\RootFileHelp;
use parallelogram\seo\rootfiles\RootFiles;
use parallelogram\seo\rootfiles\RootFileStatus;
use parallelogram\seo\rootfiles\RootFileTypes;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * The control panel's root-file pages: the list of files for a site, and
 * the page for editing one file's body.
 *
 * @internal
 */
final class RootFilePagesController extends Controller
{
    /**
     * Shows the site's saved body, or the default, or the body a failed save
     * posted (passed back as a route param). A file just added from the
     * modal shows its kind's example text (`starter`) until it's saved.
     *
     * @throws ForbiddenHttpException When the user can't edit root files.
     * @throws NotFoundHttpException When the file or site doesn't exist.
     */
    public function actionEdit(
        string $handle,
        ?string $site = null,
        ?string $body = null,
        ?string $starter = null,
    ): Response {
        $this->requirePermission(Plugin::PERMISSION_EDIT_ROOT_FILES);

        $model   = RootFileLookup::site($site);
        $file    = RootFileLookup::file($handle);
        $saved   = (new DbRootFileBodies())->find((int) $model->id, $file->handle);
        $example = RootFileTypes::starter($starter ?? '');

        return $this->renderTemplate('p-seo/_root-files/edit', [
            'site'     => $model,
            'file'     => $file,
            'body'     => $body ?? $saved ?? ('' === $example ? $file->defaultBody : $example),
            'saved'    => null !== $saved,
            'builtIn'  => RootFiles::isBuiltIn($file->handle),
            'shadowed' => RootFileLookup::isShadowed($file),
            'help'     => RootFileHelp::for($file->path),
        ]);
    }

    /**
     * @throws ForbiddenHttpException When the user can't edit root files.
     * @throws NotFoundHttpException When the site doesn't exist.
     */
    public function actionIndex(?string $site = null): Response
    {
        $this->requirePermission(Plugin::PERMISSION_EDIT_ROOT_FILES);

        $model = RootFileLookup::site($site);
        $files = [];

        $bodies = (new DbRootFileBodies())->forSite((int) $model->id);

        foreach (RootFileServices::config()->all()->files as $file) {
            $files[] = [
                'file'     => $file,
                'status'   => RootFileStatus::for($file, $bodies[$file->handle] ?? null),
                'shadowed' => RootFileLookup::isShadowed($file),
            ];
        }

        return $this->renderTemplate('p-seo/_root-files/index', [
            'site'  => $model,
            'files' => $files,
            'env'   => Craft::$app->env ?? '',
            'kinds' => RootFileTypes::choices(),
        ]);
    }
}
