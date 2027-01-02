<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\CallableTaxonomy\ConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceVote;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use PhpParser\Node\FunctionLike;
use PHPStan\Analyser\Scope;

final class UnknownConstraintVoter implements ConstraintVoter
{
    #[Query]
    public function vote(
        FunctionLike $callable,
        Scope $scope,
        ReflectedConstraint $constraint,
    ): EvidenceVote {
        return EvidenceVote::unknown('no evidence voter is registered for the reflected constraint');
    }
}
