<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustNotGroupImportedClassNames;

// Case 1: a two-member group declaration; the declaration alone violates.
use PhpParser\Node\{Expr, Expr\BinaryOp};
// Case 2: a nested-prefix group declaration, with aliased members to avoid collisions.
use PhpParser\Node\Expr\{BinaryOp as NodeBinaryOp, AssignOp};
// Case 3: a single-member group declaration is still a group declaration.
use PhpParser\{Node\Scalar};

/**
 * @return list<string>
 */
function noncompliantCases(): array
{
    return [
        // Case 2 reference to a grouped, aliased class name.
        NodeBinaryOp::class,
        // Case 2 reference to a grouped class name.
        AssignOp::class,
        // Case 3 reference to a single-member group import.
        Scalar::class,
    ];
}
