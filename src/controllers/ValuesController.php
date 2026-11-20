<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\elements\Asset;
use craft\helpers\Cp;
use craft\helpers\Json;
use craft\web\Controller;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\Services;
use parallelogram\seo\Plugin;
use parallelogram\seo\support\Read;
use parallelogram\seo\values\OrganizationTypes;
use parallelogram\seo\values\ProfileChecks;
use parallelogram\seo\values\SiteValues;
use parallelogram\seo\values\ValuesForm;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function implode;

/**
 * The site values page: site name, defaults and patterns, the organisation
 * and its social profiles, per site.
 *
 * @internal
 */
final class ValuesController extends Controller
{
    private static function asset(?int $id): ?Asset
    {
        return null === $id ? null : self::only(Asset::find()->id($id)->one());
    }

    private static function only(mixed $found): ?Asset
    {
        return $found instanceof Asset ? $found : null;
    }

    /**
     * Shows the site's saved values, or what a failed save posted (passed
     * back as a route param).
     *
     * @throws ForbiddenHttpException When the user can't edit SEO values.
     * @throws NotFoundHttpException When the site doesn't exist.
     */
    public function actionEdit(?string $site = null, ?string $posted = null): Response
    {
        $this->requirePermission(Plugin::PERMISSION_EDIT_VALUES);

        $model = null === $site ? Cp::requestedSite() : Craft::$app->getSites()->getSiteByHandle($site);

        if (null === $model) {
            throw new NotFoundHttpException('Site not found.');
        }

        $values = null === $posted
            ? (new DbSiteValuesRepository())->forSite((int) $model->id)
            : SiteValues::fromArray(Read::array(Json::decodeIfJson($posted)));

        return $this->renderTemplate('p-seo/_values/edit', [
            'site'              => $model,
            'values'            => $values,
            'form'              => new ValuesForm($values->identity),
            'organisationTypes' => OrganizationTypes::options(),
            'localTypes'        => OrganizationTypes::localTypes(),
            'defaultImage'      => self::asset($values->defaults->imageId),
            'logo'              => self::asset($values->identity->logoId),
        ]);
    }

    /**
     * Saves the site's values, unless a social profile's address isn't a
     * full web address.
     *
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
        $values                   = SiteValues::fromArray($posted);
        $invalid                  = (new ProfileChecks($values->identity->presence->profiles))->invalidUrls();

        if ([] !== $invalid) {
            return $this->asFailure(
                'Values weren’t saved. These social profile addresses need to start with https://: '
                    . implode(', ', $invalid),
                routeParams: ['posted' => Json::encode($values->toArray())],
            );
        }

        Services::editor()->save($siteId, $values);

        return $this->asSuccess('SEO values saved.');
    }
}
