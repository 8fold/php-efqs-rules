<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

// Rationale: instance, static, and magic methods with no taxonomy attribute.
final class UndeclaredMethods
{
    public function undeclaredInstance(): int
    {
        return 1;
    }

    public static function undeclaredStatic(): self
    {
        return new self();
    }

    public function __toString(): string
    {
        return '';
    }

    // Rationale: a native attribute is not a taxonomy attribute.
    #[\Deprecated]
    public function undeclaredNative(): string
    {
        return '';
    }
}
