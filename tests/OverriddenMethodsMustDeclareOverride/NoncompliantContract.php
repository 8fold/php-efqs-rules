<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

interface Contract
{
    public function contract(): void;
}
