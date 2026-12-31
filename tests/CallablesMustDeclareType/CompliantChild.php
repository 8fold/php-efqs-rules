<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsContracts\Callables\MagicToString;
use Eightfold\EfqsContracts\Callables\NamedConstructor;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\Tests\CallablesMustDeclareType\CompliantBase;
use Eightfold\EfqsRules\Tests\CallablesMustDeclareType\CompliantContract;
use Eightfold\EfqsRules\Tests\CallablesMustDeclareType\ConsumerMethodMarker;

#[SubclassRationale('Implements the abstract method and the interface method, declaring each directly.')]
final class CompliantChild extends CompliantBase implements CompliantContract
{
    #[InstanceMethod]
    public function render(): string
    {
        return '';
    }

    #[InstanceMethod]
    public function label(): string
    {
        return '';
    }

    #[NamedConstructor]
    public static function make(): self
    {
        return new self();
    }

    #[MagicToString]
    public function __toString(): string
    {
        return '';
    }

    #[ConsumerMethodMarker]
    public function isEmpty(): bool
    {
        return $this->render() === '';
    }
}
