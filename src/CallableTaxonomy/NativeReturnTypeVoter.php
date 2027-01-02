<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\CallableTaxonomy\ConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceVote;
use Eightfold\EfqsRules\CallableTaxonomy\NativeReturnType;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use Eightfold\EfqsRules\CallableTaxonomy\TaxonomyRecommendation;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\PrettyPrinter\Standard;
use PHPStan\Analyser\Scope;

final class NativeReturnTypeVoter implements ConstraintVoter
{
    #[MagicConstruct]
    public function __construct(private readonly NativeReturnType $expectedType)
    {
    }

    #[Query]
    public function vote(
        FunctionLike $callable,
        Scope $scope,
        ReflectedConstraint $constraint,
    ): EvidenceVote {
        $returnType = $callable->getReturnType();
        if ($returnType === null) {
            return EvidenceVote::unknown('the callable has no native return type');
        }

        $actualType = (new Standard())->prettyPrint([$returnType]);
        $evidence = 'the native return type is `' . $actualType . '`';
        $recommendation = (new TaxonomyRecommendation())->forReturnConstraint(
            $constraint,
            $callable,
            $scope,
            $actualType,
        );
        if (($returnType instanceof Identifier) && $returnType->toString() === $this->expectedType->value) {
            return EvidenceVote::yes($evidence, $recommendation);
        }

        return EvidenceVote::no($evidence, $recommendation);
    }
}
