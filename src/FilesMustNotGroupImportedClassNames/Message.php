<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustNotGroupImportedClassNames;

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
        Import each class name with its own use declaration: `{$operand}`.
        MESSAGE;
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'A grouped import list is harder to read and edit; reordering one member means unpicking the group.';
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
