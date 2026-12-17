<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Dependency;

#[Table(name: 'obj_items', prefix: 'oi')]
#[Dependency(class: FixtureDependency::class)]
#[Dependency(class: FixtureDependency::class, groups: 'edit')]
class DependencyObject
{
    public function __construct(
        #[Column]
        public readonly string $name,

        #[Column]
        public readonly bool $active,
    )
    {
    }
}
