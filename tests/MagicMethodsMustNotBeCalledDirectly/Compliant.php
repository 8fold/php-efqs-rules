<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly;

use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly\CompliantMagicMethodsTarget;

/**
 * @return list<mixed>
 */
#[StandaloneFunction]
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
