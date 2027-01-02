<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly;

use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly\MagicMethods;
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
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(91, 14, MagicMethods::ToString->value),
            self::diagnostic(92, 14, MagicMethods::Invoke->value),
            self::diagnostic(93, 14, MagicMethods::Get->value),
            self::diagnostic(94, 14, MagicMethods::Set->value),
            self::diagnostic(95, 14, MagicMethods::Isset->value),
            self::diagnostic(96, 14, MagicMethods::Unset->value),
            self::diagnostic(97, 14, MagicMethods::Clone->value),
            self::diagnostic(98, 14, MagicMethods::Construct->value),
            self::diagnostic(99, 14, MagicMethods::Destruct->value),
            self::diagnostic(100, 14, MagicMethods::Sleep->value),
            self::diagnostic(101, 14, MagicMethods::Wakeup->value),
            self::diagnostic(102, 14, MagicMethods::Serialize->value),
            self::diagnostic(103, 14, MagicMethods::Unserialize->value),
            self::diagnostic(104, 14, MagicMethods::Call->value),
            self::diagnostic(105, 37, MagicMethods::CallStatic->value),
            self::diagnostic(106, 37, MagicMethods::SetState->value),
            self::diagnostic(107, 15, MagicMethods::ToString->value),
            self::diagnostic(108, 26, MagicMethods::ToString->value),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $method): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->method = $method;

        return $diagnostic;
    }
}
