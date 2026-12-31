<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsContracts\Callables\InstanceMethod;

interface CompliantContract
{
    // Interface methods declare their taxonomy on the signature.
    #[InstanceMethod]
    public function label(): string;
}
