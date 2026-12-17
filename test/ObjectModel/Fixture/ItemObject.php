<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\CallableRef;
use Zalt\Model\Mapping\Custom;
use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\JoinType;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Form\CheckboxElement;
use Zalt\Model\Mapping\Form\TextAreaElement;
use Zalt\Model\Mapping\Form\TextElement;
use Zalt\Model\Mapping\Trans;
use Zalt\Model\Mapping\Transformer;

#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_groups', joinFields: ['oi_id_group' => 'og_id_group'], joinType: JoinType::LEFT, groups: ['show'])]
#[Transformer(class: FixtureTransformer::class, groups: 'edit')]
class ItemObject
{
    public function __construct(
        // Explicit name is used as is (no table prefix): oi_id_item, aliased as 'id'
        #[Column(name: 'oi_id_item')]
        public readonly int $id,

        // Base settings plus an edit variant that overrides label and readonly
        #[Column]
        #[TextElement(label: new Trans('Name'), readonly: true)]
        #[TextElement(label: new Trans('Full name'), readonly: false, groups: ['edit'])]
        public readonly string $name,

        // Only mapped in the edit group, string groups notation
        #[Column(groups: 'edit')]
        #[TextAreaElement(label: 'Description', groups: 'edit')]
        public readonly ?string $description,

        #[Column(name: 'oi_active')]
        #[CheckboxElement(label: 'Active', multiOptions: new CallableRef(FixtureOptions::class, 'getYesNo'))]
        // Variant only changes the label, base multiOptions must survive
        #[CheckboxElement(label: 'Is active', groups: ['edit'])]
        #[Custom(options: ['customSetting' => 'custom value'])]
        public readonly bool $isActive,

        // Column prefix overrides the table prefix: legacy_code
        #[Column(name: 'code', prefix: 'legacy')]
        #[TextElement(label: 'Legacy code')]
        public readonly ?string $code,

        public readonly ?string $notMapped = null,
    )
    {
    }
}
