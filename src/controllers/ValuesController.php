<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\elements\Asset;
use craft\helpers\Cp;
use craft\web\Controller;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\Services;
use parallelogram\seo\Plugin;
use parallelogram\seo\support\Read;
use parallelogram\seo\values\SiteValues;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * The site values page: site name, defaults and patterns, per site.
 *
 * @internal
 */
final class ValuesController extends Controller
{
    /**
     * @throws ForbiddenHttpException When the user can't edit SEO values.
     * @throws NotFoundHttpException When the site doesn't exist.
     */
    public function actionEdit(?string $site = null): Response
    {
        $this->requirePermission(Plugin::PERMISSION_EDIT_VALUES);

        $model = null === $site ? Cp::requestedSite() : Craft::$app->getSites()->getSiteByHandle($site);

        if (null === $model) {
            throw new NotFoundHttpException('Site not found.');
        }

        $values = (new DbSiteValuesRepository())->forSite((int) $model->id);

        return $this->renderTemplate('p-seo/_values/edit', [
            'site'         => $model,
            'values'       => $values,
            'defaultImage' => null === $values->defaults->imageId
                ? null
                : Asset::find()->id($values->defaults->imageId)->one(),
            'logo'         => null === $values->identity->logoId
                ? null
                : Asset::find()->id($values->identity->logoId)->one(),
        ]);
    }

    /**
     * @throws BadRequestHttpException When the site is missing.
     * @throws ForbiddenHttpException When the user can't edit SEO values.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission(Plugin::PERMISSION_EDIT_VALUES);

        $siteId                   = (int) Read::scalar($this->request->getRequiredBodyParam('siteId'));
        $posted                   = Read::array($this->request->getBodyParam('values'));
        $identity                 = Read::array($posted['identity'] ?? null);
        $identity['logoId']       = Read::array($identity['logoId'] ?? null)[0] ?? null;
        $posted['identity']       = $identity;
        $posted['defaultImageId'] = Read::array($posted['defaultImageId'] ?? null)[0] ?? null;
        $posted['tracking']       = (new DbSiteValuesRepository())->forSite($siteId)->tracking->toArray();

        Services::editor()->save($siteId, SiteValues::fromArray($posted));

        return $this->asSuccess('SEO values saved.');
    }
}
