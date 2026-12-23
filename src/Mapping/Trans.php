<?php

namespace Zalt\Model\Mapping;

/**
 * Marks a string in an attribute for later translations
 *
 * Gettext/poedit treats a line containing a #[ as a comment,
 * so put Trans on its own line!
 */
class Trans
{
    public function __construct(
        public readonly string $id,
    )
    {
    }
}