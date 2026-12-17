<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\CallableRef;
use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\Meta;
use Zalt\Model\Mapping\Trans;

#[Table(name: 'obj_items', prefix: 'oi')]
#[Meta('fixtureSetting', 'base')]
#[Meta('fixtureSetting', 'edit', groups: 'edit')]
#[Meta('fixtureOptions', new CallableRef(FixtureOptions::class, 'getYesNo'))]
#[Meta('fixtureLabel', new Trans('Translated'))]
// Explicit Meta is applied last, so it overrides the Table prefix
#[Meta('prefix', 'custom', groups: 'override')]
class MetaObject
{
    public function __construct(
        #[Column(name: 'oi_id_item')]
        public readonly int $id,
    )
    {
    }
}
