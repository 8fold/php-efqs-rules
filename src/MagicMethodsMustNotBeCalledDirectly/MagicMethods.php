<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly;

use Eightfold\EfqsContracts\Callables\Query;

enum MagicMethods: string
{
    case UnknownMagicMethod = '';
    case Construct = '__construct';
    case Destruct = '__destruct';
    case Call = '__call';
    case CallStatic = '__callStatic';
    case Get = '__get';
    case Set = '__set';
    case Isset = '__isset';
    case Unset = '__unset';
    case Sleep = '__sleep';
    case Wakeup = '__wakeup';
    case Serialize = '__serialize';
    case Unserialize = '__unserialize';
    case ToString = '__toString';
    case Invoke = '__invoke';
    case SetState = '__set_state';
    case Clone = '__clone';
    case DebugInfo = '__debugInfo';

    #[Query]
    public function lowercaseValue(): string
    {
        return strtolower($this->value);
    }

    #[Query]
    public static function fromMethodName(string $method): self
    {
        $normalized = strtolower($method);
        foreach (self::cases() as $magicMethod) {
            if ($magicMethod->lowercaseValue() === $normalized) {
                return $magicMethod;
            }
        }

        return self::UnknownMagicMethod;
    }
}
