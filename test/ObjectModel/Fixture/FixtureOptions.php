<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

/**
 * Target for CallableRef attributes in the fixtures
 */
class FixtureOptions
{
    public function getYesNo(): array
    {
        return [1 => 'Yes', 0 => 'No'];
    }
}
