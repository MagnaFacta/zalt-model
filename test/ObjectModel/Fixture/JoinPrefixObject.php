<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\JoinType;
use Zalt\Model\Mapping\Database\Table;

#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_groups', joinFields: ['oi_id_group' => 'og_id_group'], joinType: JoinType::LEFT, prefix: 'og')]
class JoinPrefixObject
{
    public function __construct(
        // Main table prefix: oi_id_item
        #[Column]
        public readonly int $idItem,

        // Main table prefix: oi_active
        #[Column]
        public readonly bool $active,

        // JoinTable prefix, referenced by table name: og_name
        #[Column(table: 'obj_groups')]
        public readonly ?string $name,
    )
    {
    }
}
