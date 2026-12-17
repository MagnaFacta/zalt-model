<?php

namespace Zalt\Model\Mapping\Naming;

use Attribute;

/**
 * Overrides the default naming strategy of the ObjectModelRepository for one model class.
 *
 * Example: #[NamingStrategy(AsIsNamingStrategy::class)]
 */
#[Attribute(Attribute::TARGET_CLASS)]
class NamingStrategy
{
    /**
     * @param class-string<NamingStrategyInterface> $class
     */
    public function __construct(
        public readonly string $class,
    )
    {
    }
}
