<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for the noncompliant fixtures, shared by every
 * analyzer test so the analyzers cannot drift apart. PHPStan reports the
 * attribute node's start line; PHPCS reports the class token's native line.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 10, 'User'),
        ];
    }

    /** @return list<stdClass> */
    #[Factory]
    public static function readonlyNoncompliant(): array
    {
        return [
            self::diagnostic(9, 19, 'ReadonlyUser'),
        ];
    }

    /** @return list<stdClass> */
    #[Factory]
    public static function misuseNoncompliant(): array
    {
        return [
            self::diagnostic(10, 1, 'FrameworkExtensionPoint', 'misuse', 11),
        ];
    }

    #[Factory]
    private static function diagnostic(
        int $line,
        int $column,
        string $className,
        string $kind = 'missing',
        ?int $phpcsLine = null,
    ): stdClass {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->className = $className;
        $diagnostic->kind = $kind;
        if ($phpcsLine !== null) {
            $diagnostic->phpcsLine = $phpcsLine;
        }

        return $diagnostic;
    }
}
