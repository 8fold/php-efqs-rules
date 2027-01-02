<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\ReturnBool;
use Eightfold\EfqsContracts\ReturnVoid;
use Eightfold\EfqsRules\CallableTaxonomy\ConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\MagicMethodName;
use Eightfold\EfqsRules\CallableTaxonomy\MagicMethodNameVoter;
use Eightfold\EfqsRules\CallableTaxonomy\NativeReturnType;
use Eightfold\EfqsRules\CallableTaxonomy\NativeReturnTypeVoter;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use Eightfold\EfqsRules\CallableTaxonomy\UnknownConstraintVoter;

final class VoterRegistry
{
    /** @var array<class-string, ConstraintVoter> */
    private array $voters;

    #[MagicConstruct]
    public function __construct()
    {
        $this->voters = [
            ReturnBool::class => new NativeReturnTypeVoter(NativeReturnType::Bool),
            ReturnVoid::class => new NativeReturnTypeVoter(NativeReturnType::Void),
        ];
    }

    #[Query]
    public function voterFor(ReflectedConstraint $constraint): ConstraintVoter
    {
        if ($constraint->name === MagicMethodName::class) {
            return new MagicMethodNameVoter($constraint->expectedMethod);
        }

        return $this->voters[$constraint->name] ?? new UnknownConstraintVoter();
    }
}
