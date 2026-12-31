<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

// Rationale: an abstract method with no taxonomy attribute.
abstract class UndeclaredBase
{
    abstract public function render(): string;
}
