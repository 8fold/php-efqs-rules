<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeStandalone;

use Eightfold\EfqsRules\Tests\ClassesMustBeStandalone\Base;


use Eightfold\EfqsContracts\AbstractRationale;

// Abstract classes stay outside this convention even when they extend.
// The rationale attribute satisfies repository analysis, not this convention.
#[AbstractRationale('Fixture extension point.')]
abstract class SpecialBase extends Base
{
}
