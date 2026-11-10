<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly;

use stdClass;

final class Message
{
    public static function main(stdClass $diagnostic): string
    {
        return 'Magic method ' . self::method($diagnostic) . '() must not be called directly;'
            . ' use the language construct it implements.';
    }

    public static function help(stdClass $diagnostic): string
    {
        return match (self::method($diagnostic)) {
            '__construct' => 'Construct with new ClassName(); a child constructor calls parent::__construct().',
            '__destruct' => 'Let the engine destroy the object; unset() releases a reference.',
            '__call', '__callStatic' => 'Call the intended method directly; the magic fallback is the engine\'s'
                . ' dispatch.',
            '__get' => 'Use property access: $object->property.',
            '__set' => 'Use property assignment: $object->property = $value.',
            '__isset' => 'Use isset($object->property).',
            '__unset' => 'Use unset($object->property).',
            '__sleep', '__serialize' => 'Serialize with serialize($object).',
            '__wakeup', '__unserialize' => 'Deserialize with unserialize($payload).',
            '__toString' => 'Cast with (string) $object.',
            '__invoke' => 'Invoke as $object(...$arguments).',
            '__set_state' => 'Export with var_export($object, true).',
            '__clone' => 'Clone with clone $object.',
            '__debugInfo' => 'Dump with var_dump($object).',
            default => 'Use the language construct implemented by the magic method.',
        };
    }

    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }

    private static function method(stdClass $diagnostic): string
    {
        return (property_exists($diagnostic, 'method') && is_string($diagnostic->method))
            ? $diagnostic->method
            : '__unknown';
    }
}
