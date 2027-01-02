<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Assertion;
use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\CommandWithStatus;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\ReturnVoid;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceState;
use Eightfold\EfqsRules\CallableTaxonomy\NativeAttributeVoter;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use Eightfold\EfqsRules\CallableTaxonomy\ThrowsExceptionVoter;
use NoDiscard;
use PhpParser\Node\FunctionLike;
use PHPStan\Analyser\Scope;
use ReflectionClass;

final class TaxonomyRecommendation
{
    #[Query]
    public function forReturnConstraint(
        ReflectedConstraint $constraint,
        FunctionLike $callable,
        Scope $scope,
        string $actualType,
    ): ?string {
        if ($constraint->name !== ReturnVoid::class) {
            return null;
        }

        if ($constraint->attributeClass === Command::class && $actualType !== 'void') {
            return $this->commandWithStatus($constraint, $callable, $scope, $actualType);
        }

        if ($constraint->attributeClass === Query::class && $actualType === 'void') {
            return $this->voidQuery($constraint, $callable, $scope);
        }

        return null;
    }

    #[Query]
    private function commandWithStatus(
        ReflectedConstraint $constraint,
        FunctionLike $callable,
        Scope $scope,
        string $actualType,
    ): string {
        $declaration = $this->shortName(CommandWithStatus::class);
        $suffix = '';
        $noDiscard = (new NativeAttributeVoter(NoDiscard::class))->vote($callable, $scope, $constraint);
        if ($noDiscard->state !== EvidenceState::Yes) {
            $suffix = ' with native #[NoDiscard]';
        }

        return 'Declare #[' . $declaration . ']' . $suffix . '; the native `' . $actualType
            . '` return provides a non-void status result.';
    }

    #[Query]
    private function voidQuery(
        ReflectedConstraint $constraint,
        FunctionLike $callable,
        Scope $scope,
    ): string {
        $throw = (new ThrowsExceptionVoter())->vote($callable, $scope, $constraint);
        if ($throw->state === EvidenceState::Yes) {
            return 'Declare #[' . $this->shortName(Assertion::class) . '] instead; '
                . 'the callable returns void and contains a throw expression.';
        }

        return 'Declare #[' . $this->shortName(Command::class) . '] instead; '
            . 'the callable returns void rather than a query result.';
    }

    /** @param class-string $className */
    #[Query]
    private function shortName(string $className): string
    {
        return (new ReflectionClass($className))->getShortName();
    }
}
