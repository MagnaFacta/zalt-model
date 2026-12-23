<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\ColumnExpression;
use Zalt\Model\Mapping\Database\GroupBy;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\Table;

/**
 * Groups on explicit fields: a parameter name and a field name
 */
#[Table(name: 'obj_items', prefix: 'oi')]
#[JoinTable(tableName: 'obj_item_tags', joinFields: ['oit_id_item' => 'oi_id_item'], prefix: 'oit')]
#[GroupBy(['id', 'oi_name'])]
class GroupedByFieldsObject
{
    public function __construct(
        #[Column(name: 'oi_id_item')]
        public readonly int $id,

        #[Column]
        public readonly string $name,

        #[Column]
        #[ColumnExpression('MAX(oit_tag)')]
        public readonly ?string $lastTag,
    )
    {
    }
}
