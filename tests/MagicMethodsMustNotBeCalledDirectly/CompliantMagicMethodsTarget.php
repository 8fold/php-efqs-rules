<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\MagicMethodsMustNotBeCalledDirectly;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\MagicGet;
use Eightfold\EfqsContracts\Callables\MagicInvoke;
use Eightfold\EfqsContracts\Callables\MagicIsset;
use Eightfold\EfqsContracts\Callables\MagicToString;
use Eightfold\EfqsContracts\Callables\MagicUnset;
use Eightfold\EfqsContracts\Callables\InstanceMethod;

final class CompliantMagicMethodsTarget
{
    public mixed $property = null;

    #[MagicConstruct]
    public function __construct()
    {
    }

    #[InstanceMethod]
    public function __render(): string
    {
        return 'rendered';
    }

    #[MagicToString]
    public function __toString(): string
    {
        return 'string';
    }

    #[MagicInvoke]
    public function __invoke(string $value): string
    {
        return $value;
    }

    #[MagicGet]
    public function __get(string $name): mixed
    {
        return null;
    }

    #[MagicIsset]
    public function __isset(string $name): bool
    {
        return false;
    }

    #[MagicUnset]
    public function __unset(string $name): void
    {
    }
}
