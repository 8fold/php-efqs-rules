<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Provides the base implementation for the fixture child.')]
class ParentClass
{
}
