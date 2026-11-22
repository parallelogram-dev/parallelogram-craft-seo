<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Craft;
use craft\base\ElementInterface;
use craft\errors\SiteNotFoundException;
use craft\web\Request;
use parallelogram\seo\profiles\Chain;
use parallelogram\seo\profiles\Chains;
use parallelogram\seo\profiles\Listing;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\profiles\ProfileWarnings;
use parallelogram\seo\profiles\SchemaMapping;
use parallelogram\seo\support\Read;

use function array_values;
use function class_exists;
use function is_array;
use function is_subclass_of;

use const SORT_DESC;

/**
 * The profile editor's form, both ways: a profile from what was posted
 * (fallback chains, schema properties, the index page picked with Craft's
 * chooser), and what the editor needs to show (the targets, the fields of a
 * target's layouts, the site defaults, the index page and a sample element).
 *
 * @internal
 */
final class ProfileForms
{
    public static function fields(): TargetFields
    {
        return new TargetFields(CommerceProductTypes::installed());
    }

    /**
     * The index page the editor chose with its Link field
     * ({@see IndexPageLinks}). A plain string, as older forms and the console
     * post, is kept as it is.
     */
    public static function indexPageFrom(Request $request): string
    {
        return self::indexPage($request->getBodyParam(IndexPageLinks::HANDLE));
    }

    /**
     * Whether the primary site has a default image and description, which
     * fallback lists end at.
     *
     * @return array{image: bool, description: bool}
     *
     * @throws SiteNotFoundException When there is no primary site.
     */
    public static function primaryDefaults(): array
    {
        $defaults = (new DbSiteValuesRepository())->forSite((int) Craft::$app->getSites()->getPrimarySite()->id)
            ->defaults;

        return ['image' => null !== $defaults->imageId, 'description' => '' !== $defaults->description];
    }

    /**
     * A profile from the editor's fields, for saving or for the sample.
     */
    public static function profileFrom(Request $request, string $uid, ProfileKey $key): Profile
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
                'indexPage' => self::indexPageFrom($request),
                'sitemap'   => $request->getBodyParam('sitemap'),
            ]),
        );
    }

    /**
     * The profiles list's rows: what each profile applies to, in plain words
     * and by kind, its schema type, how its pages appear in the sitemap and
     * what it should warn about.
     *
     * @param list<Profile> $profiles
     *
     * @return list<array{profile: Profile, name: string, type: string, schema: string|null, sitemap: string, warnings: list<string>}>
     *
     * @throws SiteNotFoundException When there is no primary site.
     */
    public static function rows(array $profiles, ProfileTargets $targets): array
    {
        $defaults = self::primaryDefaults();
        $rows     = [];

        foreach ($profiles as $profile) {
            $rows[] = [
                'profile'  => $profile,
                'name'     => $targets->plainName($profile->key),
                'type'     => $profile->key->target->label(),
                'schema'   => $profile->schema?->type,
                'sitemap'  => ProfileWarnings::sitemap($profile),
                'warnings' => ProfileWarnings::for($profile, $defaults),
            ];
        }

        return $rows;
    }

    /**
     * The newest element the profile applies to, as the live sample's
     * starting point. Null when there's none, or its element type isn't
     * installed (Commerce products without Commerce).
     *
     * @param array<string, int> $criteria
     *
     * @return array{id: int, title: string}|null
     */
    public static function sampleElement(string $elementType, array $criteria): ?array
    {
        if (! class_exists($elementType) || ! is_subclass_of($elementType, ElementInterface::class)) {
            return null;
        }

        $query = $elementType::find();
        Craft::configure($query, $criteria);

        return self::sample($query->orderBy(['elements.dateUpdated' => SORT_DESC])->one());
    }

    public static function targets(): ProfileTargets
    {
        return new ProfileTargets(
            array_values(Craft::$app->getEntries()->getAllSections()),
            array_values(Craft::$app->getEntries()->getAllEntryTypes()),
            array_values(Craft::$app->getCategories()->getAllGroups()),
            self::fields()->productTypes(),
        );
    }

    /**
     * The Link field's posted array, or a plain string kept as it is.
     */
    private static function indexPage(mixed $posted): string
    {
        return is_array($posted) ? IndexPageLinks::fromPost($posted) : Read::string($posted);
    }

    /**
     * @return array{id: int, title: string}|null
     */
    private static function sample(mixed $element): ?array
    {
        return $element instanceof ElementInterface ? ['id' => (int) $element->id, 'title' => (string) $element] : null;
    }
}
