<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use craft\web\Controller;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFiles;
use parallelogram\seo\support\Read;
use Throwable;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

use function explode;

/**
 * Lets admins add root files, change where and how any file is served, and
 * remove the files they added, in project config. Needs admin changes to be
 * allowed in the environment.
 *
 * @internal
 */
final class RootFileConfigController extends Controller
{
    /**
     * Removes a file's project config entry: a file an admin added is gone,
     * and a built-in file goes back to how it ships.
     *
     * @throws BadRequestHttpException When the handle is missing.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws Throwable When project config can't be written.
     */
    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();

        $handle = Read::scalar($this->request->getRequiredBodyParam('handle'));
        RootFileServices::config()->delete($handle);

        return $this->asSuccess(
            RootFiles::isBuiltIn($handle) ? "{$handle} is back to how it ships." : "{$handle} removed.",
        );
    }

    /**
     * @throws BadRequestHttpException When the handle is missing.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws Throwable When project config can't be written.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();

        $handle = Read::scalar($this->request->getRequiredBodyParam('handle'));
        $file   = RootFile::fromConfig(
            $handle,
            [
                'path'         => $this->request->getBodyParam('path'),
                'contentType'  => $this->request->getBodyParam('contentType'),
                'environments' => explode(',', Read::scalar($this->request->getBodyParam('environments'))),
            ],
            (new RootFiles(RootFiles::builtIn()))->byHandle($handle),
        );

        if (null === $file) {
            return $this->asFailure(
                'Handles start with a letter and use letters, numbers, - and _; paths are relative, e.g. .well-known/security.txt.',
            );
        }

        RootFileServices::config()->save($file);

        return $this->asSuccess("{$file->path} saved.");
    }
}
