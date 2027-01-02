<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'methodName') === false
            || is_string($diagnostic->methodName) === false
        ) {
            return '';
        }

        return "Declare the `#[Override]` attribute on the overriding method: `{$diagnostic->methodName}`.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Methods that override a concrete parent-class method MUST declare the native Override attribute.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
