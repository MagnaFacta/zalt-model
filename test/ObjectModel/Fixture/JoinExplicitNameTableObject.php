<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\JoinType;
use Zalt\Model\Mapping\Database\Table;

#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_groups', joinFields: ['oi_id_group' => 'og_id_group'], joinType: JoinType::LEFT, prefix: 'og')]
class JoinExplicitNameTableObject
{
    public function __construct(
        #[Column]
        public readonly int $idItem,

        // Explicit name with table: the JoinTable prefix is not added again (no og_og_name)
        #[Column(name: 'og_name', table: 'obj_groups')]
        public readonly ?string $groupName,
    )
    {
    }
}
