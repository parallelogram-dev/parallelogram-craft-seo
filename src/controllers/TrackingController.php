<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use craft\helpers\Json;
use craft\web\Controller;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\craft\Services;
use parallelogram\seo\Plugin;
use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\Consent;
use parallelogram\seo\tracking\Provider;
use parallelogram\seo\tracking\Tracking;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function array_keys;
use function implode;

/**
 * The tracking page: tracker ids, whether ParallelogramJS loads them, and
 * Consent Mode defaults, per site.
 *
 * @internal
 */
final class TrackingController extends Controller
{
    /**
     * Shows the site's saved tracking, or what a failed save posted (passed
     * back as a route param).
     *
     * @throws ForbiddenHttpException When the user can't edit tracking.
     * @throws NotFoundHttpException When the site doesn't exist.
     */
    public function actionEdit(?string $site = null, ?string $posted = null): Response
    {
        $this->requirePermission(Plugin::PERMISSION_EDIT_TRACKING);

        $model    = RootFileLookup::site($site);
        $tracking = null === $posted
            ? (new DbSiteValuesRepository())->forSite((int) $model->id)->tracking
            : Tracking::fromArray(Read::array(Json::decodeIfJson($posted)));
        $invalid = [];

        foreach ($tracking->invalid() as $provider) {
            $invalid[] = $provider->value;
        }

        return $this->renderTemplate('p-seo/_tracking/edit', [
            'site'         => $model,
            'tracking'     => $tracking,
            'providers'    => Provider::cases(),
            'invalid'      => $invalid,
            'consentTypes' => array_keys(Consent::DEFAULT_STATES),
        ]);
    }

    /**
     * Saves the site's tracking, unless an id doesn't look like its
     * provider's, and purges the site's cached pages.
     *
     * @throws BadRequestHttpException When the site is missing.
     * @throws ForbiddenHttpException When the user can't edit tracking.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the site doesn't exist.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission(Plugin::PERMISSION_EDIT_TRACKING);

        $site     = RootFileLookup::siteById($this->request->getRequiredBodyParam('siteId'));
        $tracking = Tracking::fromArray(Read::array($this->request->getBodyParam('tracking')));
        $invalid  = [];

        foreach ($tracking->invalid() as $provider) {
            $invalid[] = $provider->label();
        }

        if ([] !== $invalid) {
            return $this->asFailure(
                'Tracking wasn’t saved. Check the id for ' . implode(', ', $invalid) . '.',
                routeParams: ['posted' => Json::encode($tracking->toArray())],
            );
        }

        $siteId = (int) $site->id;
        Services::editor()->save(
            $siteId,
            (new DbSiteValuesRepository())->forSite($siteId)
                ->withTracking($tracking),
        );

        return $this->asSuccess('Tracking saved.');
    }
}
