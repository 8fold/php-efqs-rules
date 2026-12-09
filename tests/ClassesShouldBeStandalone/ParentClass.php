<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\AbstractRationale;

// The fixture parent is abstract: extension points declare themselves with
// both the keyword and an explicit rationale.
#[AbstractRationale('Fixture extension point.')]
abstract class ParentClass
{
}
