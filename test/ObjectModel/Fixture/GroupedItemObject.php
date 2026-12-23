<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\ColumnExpression;
use Zalt\Model\Mapping\Database\GroupBy;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\Key;
use Zalt\Model\Mapping\Database\Table;

/**
 * Item 1 has two tags, so the join returns three rows for two items
 */
#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_item_tags', joinFields: ['oit_id_item' => 'oi_id_item'], prefix: 'oit')]
#[GroupBy]
class GroupedItemObject
{
    public function __construct(
        // Grouped by default, as it is the key
        #[Column(name: 'oi_id_item')]
        #[Key]
        public readonly int $id,

        #[Column]
        #[ColumnExpression('COUNT(oit_tag)')]
        public readonly int $tagCount,
    )
    {
    }
}
