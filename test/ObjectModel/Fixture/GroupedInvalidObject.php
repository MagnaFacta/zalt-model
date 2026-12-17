<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\GroupBy;
use Zalt\Model\Mapping\Database\Key;
use Zalt\Model\Mapping\Database\Table;

/**
 * $name is neither grouped nor an expression
 */
#[Table(name: 'obj_items', prefix: 'oi')]
#[GroupBy]
class GroupedInvalidObject
{
    public function __construct(
        #[Column(name: 'oi_id_item')]
        #[Key]
        public readonly int $id,

        #[Column]
        public readonly string $name,
    )
    {
    }
}
