<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\CallableTaxonomy\ConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceVote;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\FunctionLike;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;

final class ThrowsExceptionVoter implements ConstraintVoter
{
    #[Query]
    public function vote(
        FunctionLike $callable,
        Scope $scope,
        ReflectedConstraint $constraint,
    ): EvidenceVote {
        $statements = $callable->getStmts();
        if ($statements === null) {
            return EvidenceVote::unknown('the callable has no implementation body to inspect for a throw expression');
        }

        $throws = (new NodeFinder())->findInstanceOf($statements, Throw_::class);
        if ($throws !== []) {
            return EvidenceVote::yes('the callable contains a throw expression');
        }

        return EvidenceVote::unknown('the callable contains no direct throw expression; called code remains unknown');
    }
}
