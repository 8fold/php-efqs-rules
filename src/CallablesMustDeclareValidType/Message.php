<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        $target = 'Function `' . self::value($diagnostic, 'name', '__unknown') . '()`';
        if (self::value($diagnostic, 'kind', 'function') === 'method') {
            $target = 'Method `' . self::value($diagnostic, 'className', '__unknown')
                . '::' . self::value($diagnostic, 'name', '__unknown') . '()`';
        }

        return $target . ' declares #[' . self::value($diagnostic, 'attribute', '__unknown')
            . '], but reflected ' . self::value($diagnostic, 'constraint', '__unknown')
            . ' is ' . self::value($diagnostic, 'level', 'MUST') . '; '
            . self::value($diagnostic, 'evidence', 'the constraint is contradicted') . '.';
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        $help = 'Change the callable or the taxonomy attribute so the reflected constraint is satisfied. '
            . 'Unknown evidence and SHOULD-level guidance do not produce this diagnostic.';
        $recommendation = self::value($diagnostic, 'recommendation', '');
        if ($recommendation === '') {
            return $help;
        }

        return $help . ' ' . $recommendation;
    }

    #[Query]
    private static function value(stdClass $diagnostic, string $property, string $fallback): string
    {
        if (property_exists($diagnostic, $property) && is_string($diagnostic->{$property})) {
            return $diagnostic->{$property};
        }

        return $fallback;
    }
}
