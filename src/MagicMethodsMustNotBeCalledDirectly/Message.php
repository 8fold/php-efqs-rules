<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly\MagicMethods;

use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        return 'Magic method ' . self::method($diagnostic) . '() must not be called directly;'
            . ' use the language construct it implements.';
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return match (MagicMethods::fromMethodName(self::method($diagnostic))) {
            MagicMethods::Construct => 'Construct with new ClassName(); a child constructor calls '
                . 'parent::__construct().',
            MagicMethods::Destruct => 'Let the engine destroy the object; unset() releases a reference.',
            MagicMethods::Call, MagicMethods::CallStatic => 'Call the intended method directly; the magic fallback '
                . 'is the engine\'s dispatch.',
            MagicMethods::Get => 'Use property access: $object->property.',
            MagicMethods::Set => 'Use property assignment: $object->property = $value.',
            MagicMethods::Isset => 'Use isset($object->property).',
            MagicMethods::Unset => 'Use unset($object->property).',
            MagicMethods::Sleep, MagicMethods::Serialize => 'Serialize with serialize($object).',
            MagicMethods::Wakeup, MagicMethods::Unserialize => 'Deserialize with unserialize($payload).',
            MagicMethods::ToString => 'Cast with (string) $object.',
            MagicMethods::Invoke => 'Invoke as $object(...$arguments).',
            MagicMethods::SetState => 'Export with var_export($object, true).',
            MagicMethods::Clone => 'Clone with clone $object.',
            MagicMethods::DebugInfo => 'Dump with var_dump($object).',
            default => 'Use the language construct implemented by the magic method.',
        };
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }

    #[Query]
    private static function method(stdClass $diagnostic): string
    {
        return (property_exists($diagnostic, 'method') && is_string($diagnostic->method))
            ? $diagnostic->method
            : '__unknown';
    }
}
