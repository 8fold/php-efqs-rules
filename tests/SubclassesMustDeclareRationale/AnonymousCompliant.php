<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale\User;

function makeUser(): object
{
    return new class extends User
    {
    };
}
