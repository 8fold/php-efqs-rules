<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

use Eightfold\EfqsContracts\Callables\InstanceMethod;

final class FinalUser
{
    // Anonymous classes are outside the convention.
    #[InstanceMethod]
    public function anonymous(): object
    {
        return new class
        {
        };
    }
}
