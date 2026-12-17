<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Form\TextElement;
use Zalt\Model\Mapping\Group;

/**
 * An attribute inside a Group must not set its own groups
 */
#[Table(name: 'obj_items', prefix: 'oi')]
class GroupSelfGroupedMemberObject
{
    public function __construct(
        #[Column]
        #[Group('edit', new TextElement(label: 'Name', groups: 'show'))]
        public readonly string $name,
    )
    {
    }
}
