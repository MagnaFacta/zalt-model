<?php

namespace Zalt\Model\Mapping\Naming;

/**
 * Converts camelCase parameter names to snake_case column names.
 *
 * patientNr -> patient_nr, idUser2 -> id_user2, patientNR -> patient_nr, HTTPCode -> http_code.
 * Names that already are snake_case are returned unchanged.
 */
class SnakeCaseNamingStrategy implements NamingStrategyInterface
{
    public function toColumnName(string $parameterName): string
    {
        $name = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $parameterName);
        $name = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $name);
        return strtolower($name);
    }
}
