<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustImportClassNames;

use stdClass;

final class Message
{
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
        Import the class with a use declaration and reference it by its unqualified name: `{$operand}`.
        MESSAGE;
    }

    public static function help(stdClass $diagnostic): string
    {
        return 'Qualified and fully qualified names belong only in use declarations; inline names hide the dependency.';
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
