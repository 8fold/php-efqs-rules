<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

// Rationale: an anonymous class method is a class method and is in scope.
function undeclaredAnonymousHost(): object
{
    return new class {
        public function undeclaredAnonymousMethod(): int
        {
            return 1;
        }
    };
}
