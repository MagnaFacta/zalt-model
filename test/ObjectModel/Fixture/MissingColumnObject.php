<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;

#[Table(name: 'obj_items', prefix: 'oi')]
class MissingColumnObject
{
    public function __construct(
        #[Column]
        public readonly string $name,

        // oi_does_not_exist is not a column of obj_items
        #[Column]
        public readonly string $doesNotExist,
    )
    {
    }
}
