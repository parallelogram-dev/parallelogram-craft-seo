<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use craft\base\Element;
use craft\elements\db\ElementQueryInterface;
use craft\elements\ElementCollection;
use Override;

/**
 * An element in a structure whose URL and ancestors are whatever a test
 * says, for breadcrumb tests without a structure section in the sandbox.
 *
 * @internal
 */
final class TreeElement extends Element
{
    /**
     * @var list<mixed> Ancestors from the root down; non-elements stand for anything odd a query might return.
     */
    public array $parents = [];

    public ?string $pageUrl = null;

    /**
     * The parents as given, including any non-elements.
     *
     * @mago-expect analysis:less-specific-nested-return-statement
     */
    #[Override]
    public function getAncestors(?int $dist = null): ElementQueryInterface|ElementCollection
    {
        return new ElementCollection($this->parents);
    }

    #[Override]
    public function getUrl(): ?string
    {
        return $this->pageUrl;
    }
}
