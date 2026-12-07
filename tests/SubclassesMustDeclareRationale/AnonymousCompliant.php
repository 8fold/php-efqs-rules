<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

abstract class User
{
}

function makeUser(): object
{
    return new class extends User
    {
    };
}
