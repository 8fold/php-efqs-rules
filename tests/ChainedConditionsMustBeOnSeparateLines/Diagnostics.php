<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ChainedConditionsMustBeOnSeparateLines;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

final class Diagnostics
{
    /** @return list<stdClass> */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(12, 4),
            self::diagnostic(16, 4),
            self::diagnostic(23, 4),
            self::diagnostic(28, 10),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operand = '$start !== false';
        $diagnostic->operator = 'and';

        return $diagnostic;
    }
}
