<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\models\Site;
use parallelogram\craftkit\cache\Tag;
use parallelogram\seo\meta\Alternates;
use parallelogram\seo\meta\ElementInput;
use parallelogram\seo\meta\ElementSource;
use parallelogram\seo\meta\Links;
use parallelogram\seo\meta\OverrideSourceInterface;
use parallelogram\seo\meta\SiteVersion;
use parallelogram\seo\profiles\ProfileKey;
use parallelogram\seo\values\SiteValues;
use yii\base\InvalidConfigException;

use function array_map;

/**
 * Gathers what the resolver needs about a Craft element, and the cache tags
 * its resolved meta depends on: the element, its site, and every profile key
 * that could apply to it. A draft's links are its canonical element's, so a
 * preview shows the URLs the published page will have.
 *
 * @internal
 */
final readonly class ElementInputs
{
    /**
     * @param list<Site> $sites Every site, for the element's other-language versions.
     */
    public function __construct(
        private ProfileConfig $profiles,
        private OverrideSourceInterface $overrides,
        private array $sites,
        private bool $xDefault,
    ) {}

    private static function url(mixed $element): ?string
    {
        return $element instanceof ElementInterface ? $element->getUrl() : null;
    }

    /**
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function input(ElementInterface $element, SiteValues $values): ElementInput
    {
        $versions = $this->versions($element);

        return new ElementInput(
            $values,
            new ElementSource(
                $element,
                new ElementFieldReader($element),
                new Links(
                    $element->getCanonical()->getUrl(),
                    $this->xDefault ? Alternates::withDefault($versions) : Alternates::withoutDefault($versions),
                ),
            ),
            $this->profiles->all()->first(ProfileKeys::for($element)),
            $this->overrides->overridesFor($element),
        );
    }

    /**
     * @return list<string>
     *
     * @throws InvalidConfigException
     */
    public function tags(ElementInterface $element): array
    {
        return [
            Tag::element((int) $element->id),
            Tag::site((int) $element->siteId),
            ...array_map(static fn(ProfileKey $key): string => $key->tag(), ProfileKeys::for($element)),
        ];
    }

    /**
     * @return list<SiteVersion>
     */
    private function versions(ElementInterface $element): array
    {
        return array_map(
            static fn(Site $site): SiteVersion => new SiteVersion(
                $site->language,
                self::url(
                    $element::find()
                        ->id($element->getCanonicalId() ?? 0)
                        ->siteId($site->id)
                        ->one(),
                ),
                $site->primary,
            ),
            $this->sites,
        );
    }
}
