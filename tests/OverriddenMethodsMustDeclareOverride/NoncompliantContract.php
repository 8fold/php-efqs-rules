<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

use Eightfold\EfqsContracts\Callables\AbstractMethod;

interface Contract
{
    #[AbstractMethod]
    public function contract(): void;
}
