<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Form\TextElement;
use Zalt\Model\Mapping\Group;

/**
 * A Group without groups would never apply when groups are requested
 */
#[Table(name: 'obj_items', prefix: 'oi')]
class GroupEmptyGroupsObject
{
    public function __construct(
        #[Column]
        #[Group([], new TextElement(label: 'Name'))]
        public readonly string $name,
    )
    {
    }
}
