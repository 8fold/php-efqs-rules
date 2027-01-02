<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\Callables\InstanceMethod;

final class FinalUser
{
    #[InstanceMethod]
    public function anonymous(): object
    {
        return new class
        {
        };
    }
}
