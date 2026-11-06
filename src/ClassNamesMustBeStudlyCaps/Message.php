<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassNamesMustBeStudlyCaps;

use StdClass;

final class Message
{
    public static function main(StdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'written') === false
            || is_string($diagnostic->written) === false
            || property_exists($diagnostic, 'expected') === false
            || is_string($diagnostic->expected) === false
        ) {
            return '';
        }

        $written = $diagnostic->written;
        $expected = $diagnostic->expected;

        return <<<MESSAGE
        Class names must be StudlyCaps: write `{$expected}` instead of `{$written}`.
        MESSAGE;
    }

    public static function help(StdClass $diagnostic): string
    {
        return 'PHP resolves class names case-insensitively, so normalising is safe;'
            . ' ::class reflects the written casing.';
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function combined(StdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
