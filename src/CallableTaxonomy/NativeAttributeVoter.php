<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\CallableTaxonomy\ConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceVote;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\FunctionLike;
use PHPStan\Analyser\Scope;

final class NativeAttributeVoter implements ConstraintVoter
{
    /** @param class-string $attributeClass */
    #[MagicConstruct]
    public function __construct(private readonly string $attributeClass)
    {
    }

    #[Query]
    public function vote(
        FunctionLike $callable,
        Scope $scope,
        ReflectedConstraint $constraint,
    ): EvidenceVote {
        $attributes = array_merge(...array_map(
            static fn (AttributeGroup $group): array => $group->attrs,
            $callable->getAttrGroups(),
        ));
        $matches = array_any(
            $attributes,
            fn (Attribute $attribute): bool => $scope->resolveName($attribute->name) === $this->attributeClass,
        );
        $evidence = 'the native #[' . $this->attributeClass . '] attribute is ';
        if ($matches) {
            return EvidenceVote::yes($evidence . 'present');
        }

        return EvidenceVote::no($evidence . 'absent');
    }
}
