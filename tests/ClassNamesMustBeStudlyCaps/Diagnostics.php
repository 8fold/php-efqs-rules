<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNamesMustBeStudlyCaps;

use StdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates where the mis-cased class name begins and quotes the
     * written name alongside its StudlyCaps normalisation. Docblock entries
     * locate the start of the tag's type expression instead: PHPCS reports
     * positions at token starts, and a docblock type expression is a single
     * token (PHPStan asserts lines only). The fixture's comments and docblock
     * prose deliberately mention stdClass and datetime in running text; prose
     * is not a type position and must not be flagged.
     *
     * @return list<StdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(10, 5, 'stdClass', 'StdClass'),
            self::diagnostic(24, 9, 'compliantTrait', 'CompliantTrait'),
            self::diagnostic(27, 13, 'stdClass', 'StdClass'),
            self::diagnostic(31, 33, 'stdClass', 'StdClass'),
            self::diagnostic(39, 11, 'stdClass', 'StdClass'),
            self::diagnostic(39, 11, 'datetime', 'DateTime'),
            self::diagnostic(40, 12, 'stdClass', 'StdClass'),
            self::diagnostic(42, 33, 'stdClass', 'StdClass'),
            self::diagnostic(42, 55, 'stdClass', 'StdClass'),
            self::diagnostic(42, 64, 'datetime', 'DateTime'),
            self::diagnostic(45, 23, 'stdClass', 'StdClass'),
            self::diagnostic(50, 15, 'datetime', 'DateTime'),
            self::diagnostic(53, 14, 'datetime', 'DateTime'),
            self::diagnostic(56, 41, 'stdClass', 'StdClass'),
            self::diagnostic(60, 13, 'stdClass', 'StdClass'),
            self::diagnostic(64, 14, 'exception', 'Exception'),
        ];
    }

    private static function diagnostic(
        int $line,
        int $column,
        string $written,
        string $expected,
    ): StdClass {
        $diagnostic = new StdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->written = $written;
        $diagnostic->expected = $expected;

        return $diagnostic;
    }
}
