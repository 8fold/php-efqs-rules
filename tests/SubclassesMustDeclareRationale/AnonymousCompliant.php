<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale\User;

#[StandaloneFunction]
function makeUser(): object
{
    return new class extends User
    {
    };
}
