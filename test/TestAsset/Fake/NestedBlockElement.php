<?php

declare(strict_types=1);

namespace parallelogram\seo\test\TestAsset\Fake;

use craft\base\Element;
use craft\base\NestedElementInterface;
use craft\base\NestedElementTrait;
use craft\fieldlayoutelements\CustomField;
use craft\fields\Dropdown;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use Override;

use function array_map;

/**
 * A block nested in its owner, as Craft 5's Matrix fields store them: it may
 * have a title, yet it reads as its fields' text. Fields named in
 * `$dropdowns` are dropdowns in its layout.
 *
 * @internal
 */
final class NestedBlockElement extends Element implements NestedElementInterface
{
    use NestedElementTrait;

    /**
     * @param array<string, mixed> $values
     * @param list<string> $dropdowns
     */
    public function __construct(
        private readonly array $values = [],
        ?string $title = null,
        int $ownerId = 1,
        private readonly array $dropdowns = [],
    ) {
        parent::__construct();
        $this->title = $title;
        $this->setOwnerId($ownerId);
    }

    #[Override]
    public function getFieldLayout(): FieldLayout
    {
        $layout = new FieldLayout();
        $tab    = new FieldLayoutTab(['layout' => $layout]);
        $tab->setElements(array_map(
            static fn(string $handle): CustomField => new CustomField(new Dropdown(['handle' => $handle])),
            $this->dropdowns,
        ));
        $layout->setTabs([$tab]);

        return $layout;
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function getSerializedFieldValues(?array $fieldHandles = null): array
    {
        return $this->values;
    }
}
