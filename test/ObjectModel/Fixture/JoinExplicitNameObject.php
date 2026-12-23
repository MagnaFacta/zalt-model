<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\JoinType;
use Zalt\Model\Mapping\Database\Table;

#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_groups', joinFields: ['oi_id_group' => 'og_id_group'], joinType: JoinType::LEFT)]
class JoinExplicitNameObject
{
    public function __construct(
        #[Column]
        public readonly int $idItem,

        // Explicit name of a joined column, no table: the main table prefix is not added
        #[Column(name: 'og_name')]
        public readonly ?string $groupName,
    )
    {
    }
}
