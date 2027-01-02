<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        return 'Each operand in a chained condition must be on its own line.';
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Lead each continuation line with its logical operator.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
