<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

// Inheritance requires an explicit reason at the subclass declaration.
class AdminUser extends User
{
}
