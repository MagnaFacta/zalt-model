<?php

namespace Zalt\Model\Mapping\Database;

use Attribute;

/**
 * Marks a field as a model key, optionally under a specific request id
 * (e.g. MetaModelInterface::REQUEST_ID1).
 *
 * Use together with #[Column]. When any field has a #[Key] the model keys are
 * replaced by the marked fields.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
class Key
{
    public function __construct(
        public readonly ?string $requestId = null,
        public readonly string|array|null $groups = null,
    )
    {
    }
}
