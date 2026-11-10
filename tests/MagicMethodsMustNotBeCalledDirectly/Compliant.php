<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly;

final class CompliantMagicMethodsTarget
{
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
}

function compliantMagicMethodConstructs(): array
{
    $object = new class extends CompliantMagicMethodsTarget {
        public function __construct()
        {
            parent::__construct();
        }
    };
    $string = (string) $object;
    $invoked = $object('value');
    $rendered = $object->__render();
    $cloned = clone $object;
    $serialized = serialize($object);
    $unserialized = unserialize($serialized);
    $isSet = isset($object->property);
    unset($object->property);
    $exported = var_export($object, true);
    $dumped = var_dump($object);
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
        $dumped,
        $variableCall,
        $arrayCallable,
        $stringCallable,
    ];
}
