<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\OverriddenMethodsMustDeclareOverride;

use stdClass;

final class Message
{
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

    public static function help(stdClass $diagnostic): string
    {
        return 'Methods that override a concrete parent-class method MUST declare the native Override attribute.';
    }

    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
