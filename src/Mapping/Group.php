<?php

namespace Zalt\Model\Mapping;

use Attribute;
/**
 * Applies the contained attributes only to the given model group(s)
 *   #[Group('edit', new TextElement(label: 'Full name'))]
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
class Group
{
    /** @var object[] */
    public readonly array $attributes;

    public function __construct(
        public readonly string|array $groups,
        object ...$attributes,
    )
    {
        $this->attributes = $attributes;
    }
}