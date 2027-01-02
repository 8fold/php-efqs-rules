<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates where the operator begins and quotes the name.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(11, 19, 'namespace\\Transport\\Send'),
            self::diagnostic(14, 13, 'namespace\\Transport\\Send'),
            self::diagnostic(17, 15, 'namespace\\measure'),
            self::diagnostic(20, 14, 'namespace\\LIMIT'),
            self::diagnostic(23, 13, 'namespace\\Transport\\Send'),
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
