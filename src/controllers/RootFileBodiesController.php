<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use craft\web\Controller;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\craft\RootFileServices;
use parallelogram\seo\Plugin;
use parallelogram\seo\support\Read;
use Twig\Error\Error;
use yii\base\Exception;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function assert;
use function trim;

/**
 * Saves, resets and previews a site's root-file bodies, for users with the
 * root-files permission. A body is only saved when it renders.
 *
 * @internal
 */
final class RootFileBodiesController extends Controller
{
    /**
     * Renders a body the editor hasn't saved yet, as JSON with either its
     * `output` or the `error` it fails with.
     *
     * @throws BadRequestHttpException When the site or body is missing.
     * @throws Exception When the sitemap's URL can't be made.
     * @throws ForbiddenHttpException When the user can't edit root files.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the site doesn't exist.
     */
    public function actionPreview(): Response
    {
        $this->requirePostRequest();
        $this->requirePermission(Plugin::PERMISSION_EDIT_ROOT_FILES);

        $site = RootFileLookup::siteById($this->request->getRequiredBodyParam('siteId'));
        $body = Read::scalar($this->request->getRequiredBodyParam('body'));

        try {
            return $this->asJson(['output' => RootFileServices::renderer($this->plugin()->getSettings())->render(
                $body,
                $site,
            )]);
        } catch (Error $error) {
            return $this->asJson(['error' => $error->getMessage()]);
        }
    }

    /**
     * Saves a site's body once it renders, or with `reset` posted, forgets
     * it so the file's default applies again.
     *
     * @throws BadRequestHttpException When the site, file or body is missing.
     * @throws Exception When the sitemap's URL can't be made.
     * @throws ForbiddenHttpException When the user can't edit root files.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the site or file doesn't exist.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission(Plugin::PERMISSION_EDIT_ROOT_FILES);

        $site = RootFileLookup::siteById($this->request->getRequiredBodyParam('siteId'));
        $file = RootFileLookup::file(Read::scalar($this->request->getRequiredBodyParam('handle')));

        if (null !== $this->request->getBodyParam('reset')) {
            RootFileServices::editor()->reset((int) $site->id, $file->handle);

            return $this->asSuccess("{$file->path} reset to its default.");
        }

        $body = Read::scalar($this->request->getRequiredBodyParam('body'));

        try {
            RootFileServices::renderer($this->plugin()->getSettings())->render($body, $site);
        } catch (Error $error) {
            return $this->asFailure("{$file->path} wasn't saved: {$error->getMessage()}", routeParams: [
                'body' => $body,
            ]);
        }

        RootFileServices::editor()->save((int) $site->id, $file->handle, $body);

        return $this->asSuccess("{$file->path} saved.");
    }

    /**
     * Switches a file on or off for a site: off saves empty text, and on
     * goes back to the file's default text. A file without default text
     * needs text written to switch it on.
     *
     * @throws BadRequestHttpException When the site, file or switch is missing.
     * @throws ForbiddenHttpException When the user can't edit root files.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the site or file doesn't exist.
     */
    public function actionSwitch(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission(Plugin::PERMISSION_EDIT_ROOT_FILES);

        $site   = RootFileLookup::siteById($this->request->getRequiredBodyParam('siteId'));
        $file   = RootFileLookup::file(Read::scalar($this->request->getRequiredBodyParam('handle')));
        $siteId = (int) $site->id;

        if ('' === Read::scalar($this->request->getRequiredBodyParam('on'))) {
            RootFileServices::editor()->save($siteId, $file->handle, body: '');

            return $this->asSuccess("/{$file->path} switched off.");
        }

        if ('' === trim($file->defaultBody)) {
            return $this->asFailure("/{$file->path} has no default text. Write its text to switch it on.");
        }

        RootFileServices::editor()->reset($siteId, $file->handle);

        return $this->asSuccess("/{$file->path} switched on.");
    }

    private function plugin(): Plugin
    {
        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');

        return $plugin;
    }
}
