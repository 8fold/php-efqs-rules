<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * @return list<stdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(91, 14, '__toString'),
            self::diagnostic(92, 14, '__invoke'),
            self::diagnostic(93, 14, '__get'),
            self::diagnostic(94, 14, '__set'),
            self::diagnostic(95, 14, '__isset'),
            self::diagnostic(96, 14, '__unset'),
            self::diagnostic(97, 14, '__clone'),
            self::diagnostic(98, 14, '__construct'),
            self::diagnostic(99, 14, '__destruct'),
            self::diagnostic(100, 14, '__sleep'),
            self::diagnostic(101, 14, '__wakeup'),
            self::diagnostic(102, 14, '__serialize'),
            self::diagnostic(103, 14, '__unserialize'),
            self::diagnostic(104, 14, '__call'),
            self::diagnostic(105, 37, '__callStatic'),
            self::diagnostic(106, 37, '__set_state'),
            self::diagnostic(107, 15, '__toString'),
            self::diagnostic(108, 26, '__toString'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $method): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->method = $method;

        return $diagnostic;
    }
}
