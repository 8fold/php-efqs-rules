<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

final class FinalUser
{
    // Anonymous classes are outside the convention.
    public function anonymous(): object
    {
        return new class
        {
        };
    }
}
