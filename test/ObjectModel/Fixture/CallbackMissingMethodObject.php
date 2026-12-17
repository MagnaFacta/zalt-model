<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\CallableRef;
use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\OnLoad;

#[Table(name: 'obj_items', prefix: 'oi')]
class CallbackMissingMethodObject
{
    public function __construct(
        #[Column]
        #[OnLoad(new CallableRef(FixtureCallbacks::class, 'doesNotExist'))]
        public readonly string $name,
    )
    {
    }
}
