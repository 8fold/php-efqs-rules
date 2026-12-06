<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

class User
{
}

// phpcs:ignore PSR1.Classes.ClassDeclaration.MultipleClasses -- The fixture contains two independent noncompliant declarations.
class AdminUser extends User
{
}
