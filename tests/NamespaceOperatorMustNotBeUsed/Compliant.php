<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed;

use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use DateTime;
use function strlen;
use const PHP_INT_MAX;

/** @return list<mixed> */
#[StandaloneFunction]
function compliantReferences(): array
{
    // A class is imported with use and referenced by its unqualified name.
    $object = new DateTime();

    // A static call goes through the imported class name.
    $now = DateTime::createFromFormat('Y', '2026');

    // A function is imported with use function and called unqualified.
    $length = strlen('x');

    // A constant is imported with use const and read unqualified.
    $limit = PHP_INT_MAX;

    // The word namespace in a string or comment is not the operator: namespace\Transport\Send.
    $text = 'namespace\Transport\Send';

    return [$object, $now, $length, $limit, $text];
}
