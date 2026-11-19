<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\helpers\StringHelper;
use craft\web\Controller;
use Exception as PhpException;
use parallelogram\seo\craft\ProfileTargets;
use parallelogram\seo\craft\Services;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\support\Read;
use yii\base\ErrorException;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\base\NotSupportedException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

use function array_values;

/**
 * Profiles: listing them for admins, and editing them where admin changes
 * are allowed. They are saved to project config.
 *
 * @internal
 */
final class ProfilesController extends Controller
{
    private static function targets(): ProfileTargets
    {
        return new ProfileTargets(
            array_values(Craft::$app->getEntries()->getAllSections()),
            array_values(Craft::$app->getEntries()->getAllEntryTypes()),
            array_values(Craft::$app->getCategories()->getAllGroups()),
        );
    }

    /**
     * @throws BadRequestHttpException When the profile ID is missing.
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException When project config can't be written.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     */
    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();

        Services::profiles()->delete(Read::string($this->request->getRequiredBodyParam('id')));

        return $this->asSuccess('Profile deleted.');
    }

    /**
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws NotFoundHttpException When the profile doesn't exist.
     * @throws PhpException When a UID for a new profile can't be generated.
     */
    public function actionEdit(?string $uid = null): Response
    {
        $this->requireAdmin();

        $profile = null === $uid ? null : Services::profiles()->all()->byUid($uid);

        if (null !== $uid && null === $profile) {
            throw new NotFoundHttpException('Profile not found.');
        }

        return $this->renderTemplate('p-seo/_profiles/edit', [
            'profile' => $profile,
            'uid'     => $profile->uid ?? StringHelper::UUID(),
            'targets' => self::targets(),
        ]);
    }

    /**
     * @throws ForbiddenHttpException When the user isn't an admin.
     */
    public function actionIndex(): Response
    {
        $this->requireAdmin(requireAdminChanges: false);

        return $this->renderTemplate('p-seo/_profiles/index', [
            'profiles' => Services::profiles()->all()->profiles,
            'targets'  => self::targets(),
            'readOnly' => ! Craft::$app->getConfig()->getGeneral()->allowAdminChanges,
        ]);
    }

    /**
     * @throws BadRequestHttpException When the profile ID is missing.
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException When project config can't be written.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();

        $request = $this->request;
        $key     = ProfileTargets::key(Read::string($request->getBodyParam('target')));

        if (null === $key) {
            return $this->asFailure('Choose what the profile applies to.');
        }

        Services::profiles()->save(new Profile(
            Read::string($request->getRequiredBodyParam('id')),
            $key,
            new Chains(
                Chain::from($request->getBodyParam('title')),
                Chain::from($request->getBodyParam('description')),
                Chain::from($request->getBodyParam('image')),
            ),
            SchemaMapping::from(
                Read::string($request->getBodyParam('schemaType')),
                Read::string($request->getBodyParam('schemaProperties')),
            ),
            Listing::fromConfig([
                'indexPage' => $request->getBodyParam('indexPage'),
                'sitemap'   => $request->getBodyParam('sitemap'),
            ]),
        ));

        return $this->asSuccess('Profile saved.');
    }
}
