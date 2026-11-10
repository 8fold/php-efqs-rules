<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly;

final class NoncompliantMagicMethodsTarget
{
    public function __construct()
    {
    }

    public function __destruct()
    {
    }

    public function __call(string $name, array $arguments): mixed
    {
        return null;
    }

    public static function __callStatic(string $name, array $arguments): mixed
    {
        return null;
    }

    public function __get(string $name): mixed
    {
        return null;
    }

    public function __set(string $name, mixed $value): void
    {
    }

    public function __isset(string $name): bool
    {
        return false;
    }

    public function __unset(string $name): void
    {
    }

    public function __sleep(): array
    {
        return [];
    }

    public function __wakeup(): void
    {
    }

    public function __serialize(): array
    {
        return [];
    }

    public function __unserialize(array $data): void
    {
    }

    public function __toString(): string
    {
        return '';
    }

    public function __invoke(mixed ...$arguments): mixed
    {
        return null;
    }

    public static function __set_state(array $properties): static
    {
        return new static();
    }

    public function __clone(): void
    {
    }

    public function __debugInfo(): ?array
    {
        return [];
    }
}

function noncompliantMagicMethodCalls(): void
{
    $object = new NoncompliantMagicMethodsTarget();
    $object->__toString(); // Noncompliant: calls the string-conversion hook directly.
    $object->__invoke('value'); // Noncompliant: calls the invocation hook directly.
    $object->__get('name'); // Noncompliant: bypasses property access.
    $object->__set('name', 'value'); // Noncompliant: bypasses property assignment.
    $object->__isset('name'); // Noncompliant: bypasses isset property access.
    $object->__unset('name'); // Noncompliant: bypasses unset property access.
    $object->__clone(); // Noncompliant: bypasses clone.
    $object->__construct(); // Noncompliant: re-initializes an existing object.
    $object->__destruct(); // Noncompliant: calls destruction directly.
    $object->__sleep(); // Noncompliant: bypasses serialization dispatch.
    $object->__wakeup(); // Noncompliant: bypasses unserialization dispatch.
    $object->__serialize(); // Noncompliant: bypasses serialization dispatch.
    $object->__unserialize([]); // Noncompliant: bypasses unserialization dispatch.
    $object->__call('missing', []); // Noncompliant: bypasses dynamic method dispatch.
    NoncompliantMagicMethodsTarget::__callStatic('missing', []); // Noncompliant: bypasses static dispatch.
    NoncompliantMagicMethodsTarget::__set_state([]); // Noncompliant: bypasses export dispatch.
    $object?->__toString(); // Noncompliant: nullsafe syntax is still a direct call.
    $callable = $object->__toString(...); // Noncompliant: first-class method callables are calls.
}
