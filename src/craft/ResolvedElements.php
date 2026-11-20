<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use craft\base\ElementInterface;
use craft\helpers\ElementHelper;
use parallelogram\craftkit\cache\TagCollectorInterface;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\seo\meta\ElementInput;
use parallelogram\seo\meta\ElementResolver;
use parallelogram\seo\meta\ResolvedElement;
use parallelogram\seo\profiles\Profile;
use parallelogram\seo\values\SiteValues;
use yii\base\InvalidConfigException;

/**
 * Resolves elements' meta, caching it per element and site with the tags it
 * depends on, which are replayed whenever it is served from the cache.
 * Unsaved elements, drafts and revisions are resolved fresh every time.
 *
 * @internal
 */
final readonly class ResolvedElements
{
    public function __construct(
        private ElementInputs $inputs,
        private ElementResolver $resolver,
        private TaggedCache $cache,
        private TagCollectorInterface $collector,
    ) {}

    /**
     * Resolves an element's meta without the cache, as the SEO field's
     * preview needs while an editor changes it.
     *
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function fresh(ElementInterface $element, SiteValues $values): ResolvedElement
    {
        return $this->resolver->resolve($this->inputs->input($element, $values));
    }

    /**
     * What a profile, saved or not, gives an element: its own SEO field is
     * left out, so the profile editor's sample shows the fallbacks alone.
     *
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function sample(ElementInterface $element, SiteValues $values, Profile $profile): ResolvedElement
    {
        $input = $this->inputs->input($element, $values);

        return $this->resolver->resolve(new ElementInput($input->site, $input->source, $profile));
    }

    /**
     * @throws InvalidConfigException When the element's profile keys can't be read.
     */
    public function resolve(?ElementInterface $element, SiteValues $values): ResolvedElement
    {
        if (null === $element) {
            return $this->resolver->resolve(new ElementInput($values));
        }

        if (null === $element->id || ElementHelper::isDraftOrRevision($element)) {
            return $this->fresh($element, $values);
        }

        return $this->cache->remember(
            "meta:{$element->siteId}:{$element->id}:" . UrlScope::key($element->siteId),
            /**
             * @throws InvalidConfigException
             */
            function () use ($element, $values): ResolvedElement {
                $this->collector->collect($this->inputs->tags($element));

                return $this->fresh($element, $values);
            },
        );
    }
}
