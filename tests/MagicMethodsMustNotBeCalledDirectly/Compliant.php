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

/**
 * @return list<mixed>
 */
function compliantMagicMethodConstructs(): array
{
    $object = new CompliantMagicMethodsTarget();
    $string = (string) $object;
    $invoked = $object('value');
    $rendered = $object->__render();
    $cloned = clone $object;
    $serialized = serialize($object);
    $unserialized = unserialize($serialized);
    $isSet = isset($object->property);
    unset($object->property);
    $exported = var_export($object, true);
    $variableMethod = '__toString';
    $variableCall = $object->$variableMethod();
    $arrayCallable = [$object, '__toString'];
    $stringCallable = 'CompliantMagicMethodsTarget::__toString';

    return [
        $string,
        $invoked,
        $rendered,
        $cloned,
        $unserialized,
        $isSet,
        $exported,
        $variableCall,
        $arrayCallable,
        $stringCallable,
    ];
}
