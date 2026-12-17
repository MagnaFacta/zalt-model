<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\CallableRef;
use Zalt\Model\Mapping\Custom;
use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\JoinType;
use Zalt\Model\Mapping\Database\Key;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Form\CheckboxElement;
use Zalt\Model\Mapping\Form\TextAreaElement;
use Zalt\Model\Mapping\Form\TextElement;
use Zalt\Model\Mapping\Group;
use Zalt\Model\Mapping\Trans;
use Zalt\Model\Mapping\Transformer;
use Zalt\Model\MetaModelInterface;

/**
 * Same mapping as ItemObject, but the group variants are written with #[Group]
 * instead of the groups: argument. Only $code differs: it has a grouped Key.
 */
#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_groups', joinFields: ['oi_id_group' => 'og_id_group'], joinType: JoinType::LEFT, groups: ['show'])]
#[Transformer(class: FixtureTransformer::class, groups: 'edit')]
class GroupAttributeItemObject
{
    public function __construct(
        #[Column(name: 'oi_id_item')]
        public readonly int $id,

        #[Column]
        #[TextElement(label: new Trans('Name'), readonly: true)]
        #[Group('edit', new TextElement(label: new Trans('Full name'), readonly: false))]
        public readonly string $name,

        // Column and element both only in the edit group, in one Group
        #[Group('edit', new Column(), new TextAreaElement(label: 'Description'))]
        public readonly ?string $description,

        #[Column(name: 'oi_active')]
        #[CheckboxElement(label: 'Active', multiOptions: new CallableRef(FixtureOptions::class, 'getYesNo'))]
        #[Group(['edit'], new CheckboxElement(label: 'Is active'))]
        #[Custom(options: ['customSetting' => 'custom value'])]
        public readonly bool $isActive,

        // Key only in the show and browse groups
        #[Column(name: 'code', prefix: 'legacy')]
        #[TextElement(label: 'Legacy code')]
        #[Group(['show', 'browse'], new Key(requestId: MetaModelInterface::REQUEST_ID1))]
        public readonly ?string $code,

        public readonly ?string $notMapped = null,
    )
    {
    }
}
