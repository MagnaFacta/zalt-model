<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\CallableRef;
use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Form\CheckboxElement;

#[Table(name: 'obj_items', prefix: 'oi')]
class MissingMethodObject
{
    public function __construct(
        #[Column]
        #[CheckboxElement(label: 'Active', multiOptions: new CallableRef(FixtureOptions::class, 'doesNotExist'))]
        public readonly bool $active,
    )
    {
    }
}
