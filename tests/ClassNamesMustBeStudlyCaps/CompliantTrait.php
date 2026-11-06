<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNamesMustBeStudlyCaps;

// A trait declaration in StudlyCaps is compliant. Declaration casing is
// already enforced in repository analysis by PSR-12's ValidClassName sniff;
// this trait exists so the fixtures have a userland trait to reference from
// class-body use statements.
trait CompliantTrait
{
}
