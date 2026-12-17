<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Dependency\DependencyAbstract;

/**
 * Makes oi_name depend on oi_active, changes nothing. Only used to check whether a #[Dependency] was added
 */
class FixtureDependency extends DependencyAbstract
{
    protected array $_defaultEffects = ['label'];

    protected array $_dependentOn = ['oi_active'];

    protected array $_effecteds = ['oi_name'];

    public function getChanges(array $context, bool $new = false): array
    {
        return [];
    }
}
