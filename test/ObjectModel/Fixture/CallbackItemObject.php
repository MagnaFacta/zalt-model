<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\CallableRef;
use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Group;
use Zalt\Model\Mapping\OnLoad;
use Zalt\Model\Mapping\OnSave;

#[Table(name: 'obj_items', prefix: 'oi')]
class CallbackItemObject
{
    public function __construct(
        #[Column(name: 'oi_id_item')]
        public readonly int $id,

        // Static callable for all groups, CallableRef to a service in the edit group
        #[Column]
        #[OnLoad([FixtureCallbacks::class, 'upper'])]
        #[OnLoad(new CallableRef(FixtureCallbacks::class, 'editLabel'), groups: 'edit')]
        public readonly string $name,

        // OnSave only, must not run on load
        #[Column]
        #[OnSave([FixtureCallbacks::class, 'markSaved'])]
        public readonly ?string $description,

        // OnSave with a constant value, nested in a Group
        #[Column(name: 'oi_active')]
        #[Group('edit', new OnSave(0))]
        public readonly bool $isActive,
    )
    {
    }
}
