<?php

declare(strict_types=1);

namespace Zalt\Model\ObjectModel\Fixture;

use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Form\TextElement;

class NoTableObject
{
    public function __construct(
        #[Column]
        #[TextElement(label: 'Title')]
        public readonly string $title,
    )
    {
    }
}
