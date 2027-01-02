<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\ReturnBool;
use Eightfold\EfqsContracts\ReturnVoid;
use Eightfold\EfqsRules\CallableTaxonomy\ConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\NativeReturnTypeVoter;
use Eightfold\EfqsRules\CallableTaxonomy\UnknownConstraintVoter;

final class VoterRegistry
{
    /** @var array<class-string, ConstraintVoter> */
    private array $voters;

    #[MagicConstruct]
    public function __construct()
    {
        $this->voters = [
            ReturnBool::class => new NativeReturnTypeVoter('bool'),
            ReturnVoid::class => new NativeReturnTypeVoter('void'),
        ];
    }

    #[Query]
    public function voterFor(string $constraintClass): ConstraintVoter
    {
        return $this->voters[$constraintClass] ?? new UnknownConstraintVoter();
    }
}
