<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Exception;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule as AliasedRule;
use Eightfold\EfqsRules\PHPStanRuleMust;
use stdClass;
use function strlen;
use const PHP_VERSION;
use function Eightfold\EfqsRules\PHPStanRuleMust\widget;
use const Eightfold\EfqsRules\PHPStanRuleMust\WIDGET;

// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses
interface LocalInterface
{
}

interface ExtendedInterface extends LocalInterface
{
}

final class PHPStanRule
{
}
// phpcs:enable PSR1.Classes.ClassDeclaration.MultipleClasses

/** @return list<object|string> */
function noncompliantReferences(): array
{
    // Instantiation with a fully qualified name hides the dependency in the body.
    $rule = new \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

    // A static call on a fully qualified name is the same hidden dependency.
    $identifier = \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule::identifier();

    // An instanceof check on a fully qualified name is the same hidden dependency.
    $isRule = $rule instanceof \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;

    // An extends reference on a fully qualified name hides the heritage.
    $extension = new class extends \Eightfold\EfqsRules\PHPStanRuleMust {
    };

    // A class-name resolution on a fully qualified name is the same hidden dependency.
    $name = \Eightfold\EfqsRules\PHPStanRuleMust::class;

    // SPL classes are not exempt: a fully qualified DateTime hides the dependency.
    $now = new \DateTime();

    // A qualified name hides the dependency just like a fully qualified name.
    $qualified = new Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

    // Qualified static references also belong in the import list.
    $qualifiedIdentifier = Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule::identifier();

    // A name anchored to the current namespace by the operator is also an undeclared dependency.
    $contract = namespace\Diagnostics::noncompliant();

    // An aliased import is exempt while the original bare name remains undeclared.
    $aliased = new AliasedRule();
    $bare = new PHPStanRule();

    return [
        $rule,
        $identifier,
        $isRule,
        $extension,
        $name,
        $now,
        $qualified,
        $qualifiedIdentifier,
        $contract,
        $aliased,
        $bare,
    ];
}

// A fully qualified parameter type is a dependency the import list does not declare.
function noncompliantParameter(\PHPStan\Analyser\Scope $scope): bool
{
    return $scope->getFile() !== '';
}

// A qualified parameter type is also a dependency the import list does not declare.
function noncompliantQualifiedParameter(Eightfold\EfqsRules\PHPStanRuleMust $rule): bool
{
    return $rule instanceof Eightfold\EfqsRules\PHPStanRuleMust;
}

// A same-namespace class reference must still be listed in the import block.
function sameNamespaceReferences(Child $rule): string
{
    // A same-namespace instantiation is an undeclared dependency.
    $created = new Child();

    // A same-namespace class reference in an anonymous class heritage is undeclared.
    $child = new class extends ConcreteParent {
    };

    // A same-namespace instanceof reference is an undeclared dependency.
    $accepted = $rule instanceof Child;

    // A same-namespace static call is an undeclared dependency.
    $diagnostic = new stdClass();

    return $accepted ? Contract::class : Child::class;
}

// An unresolved bare name is outside this convention's scope.
function unresolvedReference(): object
{
    return new MissingClass();
}

function sameNamespaceShapes(Contract $contract): string
{
    $implementation = new class implements Contract, ExtendedInterface {
        use SuppliesMarkedSave;

        public function contract(): void
        {
        }

        public function nullable(): ?Contract
        {
            return null;
        }
    };
    $pollutedFunctionImport = new widget();
    $pollutedConstantImport = new WIDGET();

    try {
        throw new Exception();
    } catch (Contract $exception) {
        return $exception->getMessage()
            . strlen((string) PHP_VERSION)
            . $contract::class
            . $implementation::class
            . $pollutedFunctionImport::class
            . $pollutedConstantImport::class;
    }
}
