<?php

namespace Zalt\Model\Mapping\Database;

use Attribute;

/**
 * Groups the model rows (SQL GROUP BY).
 *
 * Without fields the model keys are used. Fields can be given as constructor
 * parameter names or as model field names.
 *
 * A grouped model selects only the grouped fields plus the fields with a
 * ColumnExpression (e.g. MAX(...)), so every other mapped field must have a
 * ColumnExpression. A grouped model is always read-only.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class GroupBy
{
    /**
     * @param string[]|null $fields
     */
    public function __construct(
        public readonly ?array $fields = null,
        public readonly string|array|null $groups = null,
    )
    {
    }
}
