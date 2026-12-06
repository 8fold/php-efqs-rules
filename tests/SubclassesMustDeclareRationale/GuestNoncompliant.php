<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

// Inheritance remains noncompliant when the subclass adds no behavior.
class GuestUser extends User
{
}
