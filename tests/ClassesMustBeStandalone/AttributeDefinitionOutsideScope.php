<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeStandalone;

use Attribute;

// Classes carrying PHP's built-in #[Attribute] marker are outside this convention.
#[Attribute]
class Marker
{
}
