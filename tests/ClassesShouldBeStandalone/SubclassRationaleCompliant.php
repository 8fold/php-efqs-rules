<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone\ParentClass;


use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Adds role-based behavior.')]
final class AdminUser extends ParentClass
{
}
