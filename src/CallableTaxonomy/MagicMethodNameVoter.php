<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\CallableTaxonomy\ConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceVote;
use Eightfold\EfqsRules\CallableTaxonomy\MagicMethodName;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;

final class MagicMethodNameVoter implements ConstraintVoter
{
    #[MagicConstruct]
    public function __construct(private readonly ?string $expectedMethod)
    {
    }

    #[Query]
    public function vote(
        FunctionLike $callable,
        Scope $scope,
        ReflectedConstraint $constraint,
    ): EvidenceVote {
        if ($this->expectedMethod === null) {
            return EvidenceVote::unknown('the taxonomy attribute does not identify a magic method name');
        }

        $evidence = 'the declared callable is not method `' . $this->expectedMethod . '()`';
        if (($callable instanceof ClassMethod) === false) {
            return EvidenceVote::no($evidence, MagicMethodName::standaloneRecommendation());
        }

        $actualMethod = $callable->name->toString();
        if (strtolower($actualMethod) === strtolower($this->expectedMethod)) {
            return EvidenceVote::yes('the declared method is `' . $actualMethod . '()`');
        }

        $recommendation = null;
        $attribute = MagicMethodName::attributeFor($actualMethod);
        if ($attribute !== null) {
            $recommendation = 'Declare #[' . $attribute . '] instead; '
                . 'the method name matches that taxonomy attribute.';
        }

        return EvidenceVote::no($evidence, $recommendation);
    }
}
