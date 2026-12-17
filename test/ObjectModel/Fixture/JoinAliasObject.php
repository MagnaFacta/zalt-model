<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\JoinType;
use Zalt\Model\Mapping\Database\Table;

#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_groups', joinFields: ['oi_id_group' => 'og_id_group'], alias: 'grp', readonly: false, joinType: JoinType::LEFT, prefix: 'og')]
class JoinAliasObject
{
    public function __construct(
        #[Column]
        public readonly int $idItem,

        // Referenced by join alias: JoinTable prefix plus alias, grp.og_name
        #[Column(table: 'grp')]
        public readonly ?string $name,
    )
    {
    }
}
