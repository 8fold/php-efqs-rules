<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsContracts\Rfc2119;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use ReflectionClass;

final class TaxonomyConstraints
{
    /** @return list<ReflectedConstraint> */
    #[Factory]
    public function forAttribute(string $attributeClass): array
    {
        if (class_exists($attributeClass) === false) {
            return [];
        }

        $constraints = [];
        $attributes = (new ReflectionClass($attributeClass))->getAttributes();
        foreach ($attributes as $attribute) {
            $instance = $attribute->newInstance();
            if (property_exists($instance, 'level') === false || $instance->level instanceof Rfc2119 === false) {
                continue;
            }

            $constraints[] = new ReflectedConstraint($attribute->getName(), $instance->level);
        }

        return $constraints;
    }
}
