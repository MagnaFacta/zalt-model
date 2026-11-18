<?php

namespace Zalt\Model\Mapping\Naming;

/**
 * Uses the parameter name unchanged as column name.
 */
class AsIsNamingStrategy implements NamingStrategyInterface
{
    public function toColumnName(string $parameterName): string
    {
        return $parameterName;
    }
}
