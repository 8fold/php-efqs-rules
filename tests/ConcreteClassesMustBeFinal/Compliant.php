<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal;

final class FinalUser
{
    // Anonymous classes cannot be declared final and are outside the convention.
    public function anonymous(): object
    {
        return new class
        {
        };
    }
}
