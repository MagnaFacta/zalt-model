<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Group;

/**
 * Table is a class attribute, it is not allowed inside a parameter Group
 */
#[Table(name: 'obj_items', prefix: 'oi')]
class GroupUnsupportedMemberObject
{
    public function __construct(
        #[Column]
        #[Group('edit', new Table(name: 'obj_groups'))]
        public readonly string $name,
    )
    {
    }
}
