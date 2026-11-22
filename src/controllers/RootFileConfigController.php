<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use craft\helpers\UrlHelper;
use craft\web\Controller;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\rootfiles\RootFile;
use parallelogram\seo\rootfiles\RootFileDraft;
use parallelogram\seo\rootfiles\RootFiles;
use parallelogram\seo\rootfiles\RootFileTypes;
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
     * Adds a kind of root file ({@see RootFileTypes}). A verification file
     * is saved with its code for the site the editor is on; the others open
     * in the editor with their example text, unsaved, so a placeholder is
     * never served.
     *
     * @throws BadRequestHttpException When the site or kind is missing.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws Throwable When project config or the body can't be written.
     */
    public function actionAdd(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();

        $site  = RootFileLookup::siteById($this->request->getRequiredBodyParam('siteId'));
        $draft = RootFileTypes::make(
            Read::scalar($this->request->getRequiredBodyParam('kind')),
            Read::array($this->request->getBodyParam('file')),
            RootFileServices::config()->all(),
        );

        if (! $draft instanceof RootFileDraft) {
            return $this->asFailure($draft);
        }

        RootFileServices::config()->save($draft->file);

        if ('' !== $draft->body) {
            RootFileServices::editor()->save((int) $site->id, $draft->file->handle, $draft->body);
        }

        $kind = Read::scalar($this->request->getRequiredBodyParam('kind'));

        return $this->asSuccess(
            "/{$draft->file->path} added.",
            redirect: UrlHelper::cpUrl(
                "p-seo/crawler-files/{$site->handle}/{$draft->file->handle}",
                '' === RootFileTypes::starter($kind) ? null : ['starter' => $kind],
            ),
        );
    }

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
