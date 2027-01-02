<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal;

use Eightfold\EfqsContracts\Callables\InstanceMethod;

final class FinalUser
{
    // Anonymous classes cannot be declared final and are outside the convention.
    #[InstanceMethod]
    public function anonymous(): object
    {
        return new class
        {
        };
    }
}
