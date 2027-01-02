<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesMustBeStandalone;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'className') === false
            || is_string($diagnostic->className) === false
            || property_exists($diagnostic, 'violation') === false
            || is_string($diagnostic->violation) === false
        ) {
            return '';
        }

        return match ($diagnostic->violation) {
            'final' => "Declare the class as final: `{$diagnostic->className}`.",
            'extends' => "Do not extend another class: `{$diagnostic->className}`.",
            default => '',
        };
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return match ($diagnostic->violation ?? null) {
            'final' => 'Final classes prevent unintended inheritance; prefer composition over inheritance.',
            'extends' => 'Standalone classes do not inherit implementation from another class; prefer composition.',
            default => '',
        };
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
