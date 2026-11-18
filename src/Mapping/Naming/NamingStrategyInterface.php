<?php

namespace Zalt\Model\Mapping\Naming;

interface NamingStrategyInterface
{
    /**
     * Turns a constructor parameter name into a column name (before any prefix is added).
     */
    public function toColumnName(string $parameterName): string;
}
