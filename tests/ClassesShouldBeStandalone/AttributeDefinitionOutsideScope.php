<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Attribute;

// PHP attribute definitions retain the established built-in marker carve-out.
#[Attribute(Attribute::TARGET_CLASS)]
class Marker
{
}
