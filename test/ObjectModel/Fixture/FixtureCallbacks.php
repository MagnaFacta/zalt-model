<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

/**
 * OnLoad / OnSave callbacks. They get ($value, $isNew, $name, $context[, $isPost]).
 */
class FixtureCallbacks
{
    public static function upper(mixed $value, mixed ...$args): mixed
    {
        return is_string($value) ? strtoupper($value) : $value;
    }

    public static function markSaved(mixed $value, mixed ...$args): mixed
    {
        return is_string($value) ? $value . ' (saved)' : $value;
    }

    public function editLabel(mixed $value, mixed ...$args): mixed
    {
        return is_string($value) ? 'edit: ' . $value : $value;
    }
}
