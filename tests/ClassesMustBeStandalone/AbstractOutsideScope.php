<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeStandalone;

use Eightfold\EfqsContracts\AbstractRationale;

// Abstract classes cannot be declared final and are outside this convention.
// The rationale attribute satisfies repository analysis, not this convention.
#[AbstractRationale('Fixture extension point.')]
abstract class Base
{
}
