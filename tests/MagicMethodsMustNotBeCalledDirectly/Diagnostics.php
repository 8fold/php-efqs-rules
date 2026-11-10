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
            self::diagnostic(91, '__toString'),
            self::diagnostic(92, '__invoke'),
            self::diagnostic(93, '__get'),
            self::diagnostic(94, '__set'),
            self::diagnostic(95, '__isset'),
            self::diagnostic(96, '__unset'),
            self::diagnostic(97, '__clone'),
            self::diagnostic(98, '__construct'),
            self::diagnostic(99, '__destruct'),
            self::diagnostic(100, '__sleep'),
            self::diagnostic(101, '__wakeup'),
            self::diagnostic(102, '__serialize'),
            self::diagnostic(103, '__unserialize'),
            self::diagnostic(104, '__call'),
            self::diagnostic(105, '__callStatic'),
            self::diagnostic(106, '__set_state'),
            self::diagnostic(107, '__toString'),
            self::diagnostic(108, '__toString'),
        ];
    }

    private static function diagnostic(int $line, string $method): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->method = $method;

        return $diagnostic;
    }
}
