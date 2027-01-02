<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\NamespaceOperatorMustNotBeUsed;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'operand') === false
            || is_string($diagnostic->operand) === false
        ) {
            return '';
        }

        $operand = $diagnostic->operand;

        return <<<MESSAGE
        Import the name with `use`, `use function`, or `use const` instead of the namespace operator: `{$operand}`.
        MESSAGE;
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'The namespace operator hides dependencies and pins functions and constants to the current namespace.';
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
