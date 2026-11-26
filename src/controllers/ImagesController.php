<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use craft\web\Controller;
use parallelogram\seo\craft\ChosenImages;
use parallelogram\seo\support\Read;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Names an image just chosen for a profile's image list, with the UID its
 * step stores.
 *
 * @internal
 */
final class ImagesController extends Controller
{
    /**
     * @throws BadRequestHttpException When the asset ID is missing.
     * @throws ForbiddenHttpException When the user isn't an admin.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the asset doesn't exist.
     */
    public function actionDescribe(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(requireAdminChanges: false);

        return $this->asJson(
            ChosenImages::byId(Read::int($this->request->getRequiredBodyParam('assetId')) ?? 0)
            ?? throw new NotFoundHttpException('Image not found.'),
        );
    }
}
