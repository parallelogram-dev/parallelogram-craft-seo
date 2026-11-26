<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\helpers\StringHelper;
use craft\web\Controller;
use Exception as PhpException;
use parallelogram\seo\craft\AvailableTargets;
use parallelogram\seo\craft\ChosenImages;
use parallelogram\seo\craft\IndexPageLinks;
use parallelogram\seo\craft\InheritedListing;
use parallelogram\seo\craft\ProfileForms;
use parallelogram\seo\craft\ProfileTargets;
use parallelogram\seo\craft\Services;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\meta\Preview;
use parallelogram\seo\Plugin;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\schema\SchemaTypeOptions;
use parallelogram\seo\schema\SchemaVocabulary;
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

use function array_map;
use function assert;
use function dirname;

/**
 * Profiles: a list for admins, a New profile modal that picks the target
 * once, and an editor with fallback lists, a live sample and schema.org
 * pickers. Profiles are saved to project config, where admin changes are
 * allowed.
 *
 * @internal
 */
final class ProfilesController extends Controller
{
    /** The compact schema.org vocabulary the editor's pickers read. */
    public const string VOCABULARY = '/web/assets/cp/dist/schemaorg.json';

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
     * Edits a profile, or starts one for the target the New profile modal
     * chose (`?target=section:{uid}`).
     *
     * @throws BadRequestHttpException When a new profile names no target, or one that already has a profile.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws NotFoundHttpException When the profile doesn't exist.
     * @throws PhpException When a UID for a new profile can't be generated.
     * @throws SiteNotFoundException When there is no primary site.
     */
    public function actionEdit(?string $uid = null): Response
    {
        $this->requireAdmin();

        $profiles = Services::profiles()->all();
        $profile  = null === $uid ? null : $profiles->byUid($uid);

        if (null !== $uid && null === $profile) {
            throw new NotFoundHttpException('Profile not found.');
        }

        $key = $profile->key ?? ProfileTargets::key(Read::string($this->request->getQueryParam('target')));

        if (null === $key || (null === $profile && null !== $profiles->first([$key]))) {
            throw new BadRequestHttpException('Choose what the new profile applies to.');
        }

        $fields = ProfileForms::fields();
        $target = ['value' => ProfileTargets::value($key), ...$fields->describe($key)];

        return $this->renderTemplate('p-seo/_profiles/edit', [
            'profile'    => $profile,
            'uid'        => $profile->uid ?? StringHelper::UUID(),
            'targetName' => ProfileForms::targets()->plainName($key),
            'target'     => $target,
            'sample'     => ProfileForms::sampleElement($target['elementType'], $target['criteria']),
            'fields'     => $fields->fields($key),
            'defaults'   => ProfileForms::primaryDefaults(),
            'images'     => ChosenImages::of($profile),
            'indexInput' => IndexPageLinks::inputHtml($profile->listing->indexPage ?? ''),
            'inherited'  => InheritedListing::include($key, $profiles),
            'types'      => SchemaTypeOptions::of(SchemaVocabulary::fromFile(dirname(__DIR__) . self::VOCABULARY)),
        ]);
    }

    /**
     * @throws ForbiddenHttpException When the user isn't an admin.
     * @throws SiteNotFoundException When there is no primary site.
     */
    public function actionIndex(): Response
    {
        $this->requireAdmin(requireAdminChanges: false);

        $profiles = Services::profiles()->all()->profiles;
        $targets  = ProfileForms::targets();

        return $this->renderTemplate('p-seo/_profiles/index', [
            'rows'      => ProfileForms::rows($profiles, $targets),
            'available' => AvailableTargets::of($targets, array_map(
                static fn(Profile $profile): ProfileKey => $profile->key,
                $profiles,
            )),
            'readOnly'  => ! Craft::$app->getConfig()->getGeneral()->allowAdminChanges,
        ]);
    }

    /**
     * What an element would get from the profile as the editor has it, for
     * the live sample.
     *
     * @throws BadRequestHttpException When the target is missing, or the element doesn't exist.
     * @throws ForbiddenHttpException When the user isn't an admin.
     * @throws InvalidConfigException When the element's site or profile keys can't be read.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     */
    public function actionSample(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(requireAdminChanges: false);

        $request = $this->request;
        $key     = ProfileTargets::key(Read::string($request->getBodyParam('target')))
            ?? throw new BadRequestHttpException('No target.');
        $element = Craft::$app->getElements()->getElementById(Read::int($request->getBodyParam('elementId')) ?? 0)
            ?? throw new BadRequestHttpException('No such element.');

        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');
        $settings = $plugin->getSettings();
        $site     = $element->getSite();

        return $this->asJson(Preview::of(
            $plugin->seo()->sample(
                $element,
                (int) $site->id,
                ProfileForms::profileFrom($request, Read::string($request->getBodyParam('id')), $key),
                new PageContext(
                    new PageRequest($element->getUrl() ?? (string) $site->getBaseUrl()),
                    $site->language,
                    live: true,
                    canonicalParams: $settings->canonicalParamList(),
                ),
            ),
            $settings->titleLimit,
            $settings->descriptionLimit,
        ));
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

        $key = ProfileTargets::key(Read::string($this->request->getBodyParam('target')));

        if (null === $key) {
            return $this->asFailure('Choose what the profile applies to.');
        }

        Services::profiles()->save(ProfileForms::profileFrom(
            $this->request,
            Read::string($this->request->getRequiredBodyParam('id')),
            $key,
        ));

        return $this->asSuccess('Profile saved.');
    }
}
