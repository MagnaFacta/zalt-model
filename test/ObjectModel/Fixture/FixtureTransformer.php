<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Transform\ModelTransformerAbstract;

/**
 * Does nothing, only used to check whether a #[Transformer] was added
 */
class FixtureTransformer extends ModelTransformerAbstract
{
}
