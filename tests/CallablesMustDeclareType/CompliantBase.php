<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsContracts\Callables\AbstractMethod;

#[AbstractRationale('Declares an abstract method that the concrete fixture implements.')]
abstract class CompliantBase
{
    #[AbstractMethod]
    abstract public function render(): string;
}
