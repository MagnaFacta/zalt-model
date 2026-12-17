<?php

namespace Zalt\Model\Mapping;

use Attribute;

#[Attribute(Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
class OnSave
{
    public function __construct(
        public readonly mixed $callable,
        public readonly string|array|null $groups = null,
    )
    {
    }
}