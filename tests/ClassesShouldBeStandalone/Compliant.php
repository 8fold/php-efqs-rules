<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

final class FinalUser
{
    public function anonymous(): object
    {
        return new class
        {
        };
    }
}
