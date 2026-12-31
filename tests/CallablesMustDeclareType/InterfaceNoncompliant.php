<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

// Rationale: an interface method with no taxonomy attribute.
interface UndeclaredContract
{
    public function label(): string;
}
