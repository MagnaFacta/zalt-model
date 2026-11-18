<?php

namespace Zalt\Model\Mapping\Database;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class JoinTable
{
    public function __construct(
        public readonly string $tableName,
        public readonly array $joinFields,
        public readonly ?string $alias = null,
        public readonly bool $readonly = true,
        public readonly JoinType $joinType = JoinType::INNER,
        public readonly string|array|null $groups = null,
        /**
         * Column prefix of this table, used for #[Column(table: ...)] parameters
         * that refer to this table (by alias or table name).
         */
        public readonly ?string $prefix = null,
    ) {}
}