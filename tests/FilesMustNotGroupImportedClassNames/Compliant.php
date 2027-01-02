<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustNotGroupImportedClassNames;

// Each imported class name gets its own use declaration.
use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use PhpParser\Node;
use PhpParser\Node\Expr;

// Function imports are out of scope: this convention covers class-name grouping only.
use function implode;

/**
 * @return list<string>
 */
#[StandaloneFunction]
function compliantCases(): array
{
    return [
        // Separate use declarations with unqualified references.
        Node::class,
        Expr::class,
        // A single function import, referenced unqualified.
        implode(', ', ['Node', 'Expr']),
    ];
}
