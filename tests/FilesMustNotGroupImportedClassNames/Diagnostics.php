<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustNotGroupImportedClassNames;

use StdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates the group use declaration and quotes it as written.
     *
     * @return list<StdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'PhpParser\Node\{Expr, Expr\BinaryOp}'),
            self::diagnostic(10, 1, 'PhpParser\Node\Expr\{BinaryOp as NodeBinaryOp, AssignOp}'),
            self::diagnostic(12, 1, 'PhpParser\{Node\Scalar}'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $operand): StdClass
    {
        $diagnostic = new StdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operand = $operand;

        return $diagnostic;
    }
}
