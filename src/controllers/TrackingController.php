<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\helpers\Json;
use craft\web\Controller;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\RootFileLookup;
use parallelogram\seo\craft\Services;
use parallelogram\seo\craft\TrackerTypeRegistry;
use parallelogram\seo\Plugin;
use parallelogram\seo\support\Read;
use parallelogram\seo\tracking\ConsentPresets;
use parallelogram\seo\tracking\PastedIds;
use parallelogram\seo\tracking\Tracking;
use parallelogram\seo\tracking\TrackingPage;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function assert;
use function implode;

/**
 * The tracking page: a site's trackers and its consent defaults.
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
        $settings = $this->plugin()->getSettings();

        return $this->renderTemplate('p-seo/_tracking/edit', [
            'site'            => $model,
            'page'            => new TrackingPage(
                $tracking,
                TrackerTypeRegistry::from($this->plugin()),
                $settings->useParallelogramJs,
                $settings->isLive(Craft::$app->env ?? '') ? null : Craft::$app->env ?? '',
            ),
            'countries'       => Craft::$app->getAddresses()->getCountryRepository()->getList(Craft::$app->language),
            'liveEnvironment' => $settings->liveEnvironment,
            'consentLabels'   => ConsentPresets::LABELS,
            'siteChoices'     => ConsentPresets::siteChoices(),
            'regionChoices'   => ConsentPresets::regionChoices(),
        ]);
    }

    /**
     * Saves the site's tracking, unless a tracker's kind is unknown or its
     * ID doesn't look like one of its kind's, and purges the site's cached
     * pages. A whole vendor snippet pasted in place of an ID is replaced by
     * the ID found in it.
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

        $site  = RootFileLookup::siteById($this->request->getRequiredBodyParam('siteId'));
        $types = TrackerTypeRegistry::from($this->plugin());
        [$tracking, $notes] = PastedIds::extract(
            Tracking::fromArray(Read::array($this->request->getBodyParam('tracking'))),
            $types,
        );
        $invalid = [];

        foreach ($tracking->invalid($types) as $entry) {
            $invalid[] = $types->get($entry->type)->info->label ?? $entry->type;
        }

        if ([] !== $invalid) {
            return $this->asFailure(
                'Tracking wasn’t saved. Check the ID for ' . implode(', ', $invalid) . '.',
                routeParams: ['posted' => Json::encode($tracking->toArray())],
            );
        }

        $siteId = (int) $site->id;
        Services::editor()->save(
            $siteId,
            (new DbSiteValuesRepository())->forSite($siteId)
                ->withTracking($tracking),
        );

        return $this->asSuccess(implode(' ', ['Tracking saved.', ...$notes]));
    }

    private function plugin(): Plugin
    {
        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');

        return $plugin;
    }
}
