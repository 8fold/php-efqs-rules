<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly;

final class CompliantMagicMethodsTarget
{
    public mixed $property = null;

    public function __construct()
    {
    }

    public function __render(): string
    {
        return 'rendered';
    }

    public function __toString(): string
    {
        return 'string';
    }

    public function __invoke(string $value): string
    {
        return $value;
    }

    public function __get(string $name): mixed
    {
        return null;
    }

    public function __isset(string $name): bool
    {
        return false;
    }

    public function __unset(string $name): void
    {
    }
}
