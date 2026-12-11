<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ChainedConditionsMustBeOnSeparateLines;

use stdClass;

final class Diagnostics
{
    /** @return list<stdClass> */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(12),
            self::diagnostic(16),
            self::diagnostic(23),
        ];
    }

    private static function diagnostic(int $line): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = 1;
        $diagnostic->operand = '$start !== false';
        $diagnostic->operator = 'and';

        return $diagnostic;
    }
}
