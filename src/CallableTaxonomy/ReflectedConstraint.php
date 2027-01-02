<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Rfc2119;

final readonly class ReflectedConstraint
{
    #[MagicConstruct]
    public function __construct(
        public string $name,
        public Rfc2119 $level,
    ) {
    }

    #[Query]
    public function shortName(): string
    {
        return array_last(explode('\\', $this->name)) ?? $this->name;
    }
}
