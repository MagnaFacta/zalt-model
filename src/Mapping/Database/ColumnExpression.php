<?php

namespace Zalt\Model\Mapping\Database;

use Attribute;
use Zalt\Model\Mapping\MetaSetterInterface;

/**
 * Sets the 'column_expression' meta value for a field, so the field is selected as an SQL expression.
 *
 * Use together with #[Column] to give the field its name.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
class ColumnExpression implements MetaSetterInterface
{
    public function __construct(
        public readonly string $column_expression,
        public readonly string|array|null $groups = null,
    )
    {
    }
}
