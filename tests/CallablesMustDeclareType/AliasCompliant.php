<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsContracts\Callables\InstanceMethod as InstanceRole;
use Eightfold\EfqsContracts\Callables\Predicate as IsPredicate;
use Eightfold\EfqsContracts\Callables\StaticMethod as ClassRole;

// An import alias resolves to the taxonomy FQCN, so the alias declares the type.
#[IsPredicate]
function aliasedPredicate(): bool
{
    return true;
}

final class AliasedCompliant
{
    #[InstanceRole]
    public function label(): string
    {
        return '';
    }

    #[ClassRole]
    public static function make(): self
    {
        return new self();
    }
}
