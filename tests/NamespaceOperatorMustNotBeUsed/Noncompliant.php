<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed;

/** @return list<mixed> */
function noncompliantReferences(): array
{
    // Instantiation through the operator hides the class dependency in the body.
    $object = new namespace\Transport\Send();

    // A static call through the operator is the same hidden dependency.
    $json = namespace\Transport\Send::json([]);

    // A function call pins resolution to this namespace and disables the global fallback.
    $length = namespace\measure('x');

    // A constant fetch pins resolution to this namespace and disables the global fallback.
    $limit = namespace\LIMIT;

    // A class-name resolution through the operator is the same hidden dependency.
    $name = namespace\Transport\Send::class;

    return [$object, $json, $length, $limit, $name];
}
