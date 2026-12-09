<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal;

// Non-compliant: this concrete class extends another class but is not final.
class Child extends AbstractUser
{
}
