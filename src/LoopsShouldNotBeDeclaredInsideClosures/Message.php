<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures;

use stdClass;

final class Message
{
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'loop') === false
            || is_string($diagnostic->loop) === false
        ) {
            return 'Loops SHOULD NOT be declared inside closures.';
        }

        return "Loops SHOULD NOT be declared inside closures; this `{$diagnostic->loop}` loop"
            . ' is declared inside a callable body.';
    }

    public static function help(stdClass $diagnostic): string
    {
        return 'Prefer an array/SPL operation or extract the operation; suppress a deliberate'
            . ' early-exit loop when the loop is clearer.';
    }

    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
