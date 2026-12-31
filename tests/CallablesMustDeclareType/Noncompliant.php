<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

// Rationale: a named function with no taxonomy attribute.
function undeclaredStandalone(): bool
{
    return true;
}
