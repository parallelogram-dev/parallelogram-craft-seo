<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\base\ElementInterface;
use craft\helpers\StringHelper;
use craft\web\Controller;
use craft\web\Request;
use Exception as PhpException;
use parallelogram\seo\craft\CommerceProductTypes;
use parallelogram\seo\craft\DbSiteValuesRepository;
use parallelogram\seo\craft\ProfileTargets;
use parallelogram\seo\craft\Services;
use parallelogram\seo\craft\TargetFields;
use parallelogram\seo\meta\PageContext;
use parallelogram\seo\meta\PageRequest;
use parallelogram\seo\meta\Preview;
use parallelogram\seo\Plugin;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileWarnings;
use parallelogram\seo\profiles\SchemaMapping;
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
use function array_values;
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

    private static function fields(): TargetFields
    {
        return new TargetFields(CommerceProductTypes::installed());
    }

    /**
     * The editor's view of the index page: an element (entry or category) by
     * its UID. Null for a plain page address or nothing.
     *
     * @return array{uid: string, title: string, type: string, url: string}|null
     */
    private static function indexElement(string $reference): ?array
    {
        $element = StringHelper::isUUID($reference) ? Craft::$app->getElements()->getElementByUid($reference) : null;

        return $element instanceof ElementInterface ? [
            'uid'   => $reference,
            'title' => (string) $element,
            'type'  => $element::lowerDisplayName(),
            'url'   => (string) $element->getCpEditUrl(),
        ] : null;
    }

    /**
     * Whether the primary site has a default image and description, which
     * fallback lists end at.
     *
     * @return array{image: bool, description: bool}
     */
    private static function primaryDefaults(): array
    {
        $defaults = (new DbSiteValuesRepository())
            ->forSite((int) Craft::$app->getSites()->getPrimarySite()->id)
            ->defaults;

        return ['image' => null !== $defaults->imageId, 'description' => '' !== $defaults->description];
    }

    /**
     * A profile from the editor's fields, for saving or for the sample.
     */
    private static function profileFrom(Request $request, string $uid, ProfileKey $key): Profile
    {
        return new Profile(
            $uid,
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
        );
    }

    private static function targets(): ProfileTargets
    {
        return new ProfileTargets(
            array_values(Craft::$app->getEntries()->getAllSections()),
            array_values(Craft::$app->getEntries()->getAllEntryTypes()),
            array_values(Craft::$app->getCategories()->getAllGroups()),
            self::fields()->productTypes(),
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
     * Edits a profile, or starts one for the target the New profile modal
     * chose (`?target=section:{uid}`).
     *
     * @throws BadRequestHttpException When a new profile names no target, or one that already has a profile.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws NotFoundHttpException When the profile doesn't exist.
     * @throws PhpException When a UID for a new profile can't be generated.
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

        $fields = self::fields();

        return $this->renderTemplate('p-seo/_profiles/edit', [
            'profile'    => $profile,
            'uid'        => $profile->uid ?? StringHelper::UUID(),
            'targetName' => self::targets()->plainName($key),
            'target'     => ['value' => ProfileTargets::value($key), ...$fields->describe($key)],
            'fields'     => $fields->fields($key),
            'defaults'   => self::primaryDefaults(),
            'index'      => self::indexElement($profile->listing->indexPage ?? ''),
            'types'      => SchemaVocabulary::fromFile(dirname(__DIR__) . self::VOCABULARY)->options(),
        ]);
    }

    /**
     * @throws ForbiddenHttpException When the user isn't an admin.
     */
    public function actionIndex(): Response
    {
        $this->requireAdmin(requireAdminChanges: false);

        $profiles = Services::profiles()->all()->profiles;
        $targets  = self::targets();
        $defaults = self::primaryDefaults();

        return $this->renderTemplate('p-seo/_profiles/index', [
            'rows'      => array_map(static fn(Profile $profile): array => [
                'profile'  => $profile,
                'name'     => $targets->plainName($profile->key),
                'type'     => $profile->key->target->label(),
                'schema'   => $profile->schema?->type,
                'sitemap'  => ProfileWarnings::sitemap($profile),
                'warnings' => ProfileWarnings::for($profile, $defaults['image'], $defaults['description']),
            ], $profiles),
            'available' => $targets->available(array_map(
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
        $element = Craft::$app->getElements()->getElementById(Read::int($request->getBodyParam('elementId')))
            ?? throw new BadRequestHttpException('No such element.');

        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');
        $settings = $plugin->getSettings();
        $site     = $element->getSite();

        return $this->asJson(Preview::of(
            $plugin->seo()->sample(
                $element,
                (int) $site->id,
                self::profileFrom($request, Read::string($request->getBodyParam('id')), $key),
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

        Services::profiles()->save(self::profileFrom(
            $this->request,
            Read::string($this->request->getRequiredBodyParam('id')),
            $key,
        ));

        return $this->asSuccess('Profile saved.');
    }
}
