<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustNotGroupImportedClassNames;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates the group use declaration and quotes it as written.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'PhpParser\Node\{Expr, Expr\BinaryOp}'),
            self::diagnostic(10, 1, 'PhpParser\Node\Expr\{BinaryOp as NodeBinaryOp, AssignOp}'),
            self::diagnostic(12, 1, 'PhpParser\{Node\Scalar}'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $operand): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operand = $operand;

        return $diagnostic;
    }
}
