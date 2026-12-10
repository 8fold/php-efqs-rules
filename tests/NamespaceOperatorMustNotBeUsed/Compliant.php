<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed;

use Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed\Transport\Send;
use function Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed\measure;
use const Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed\LIMIT;

/** @return list<mixed> */
function compliantReferences(): array
{
    // A class is imported with use and referenced by its unqualified name.
    $object = new Send();

    // A static call goes through the imported class name.
    $json = Send::json([]);

    // A function is imported with use function and called unqualified.
    $length = measure('x');

    // A constant is imported with use const and read unqualified.
    $limit = LIMIT;

    // The word namespace in a string or comment is not the operator: namespace\Transport\Send.
    $text = 'namespace\Transport\Send';

    return [$object, $json, $length, $limit, $text];
}
