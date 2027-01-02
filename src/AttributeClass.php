<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules;

use Eightfold\EfqsContracts\Callables\Query;
use Attribute;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;

final class AttributeClass
{
    #[Query]
    public static function isDecorated(Class_ $class, Scope $scope): bool
    {
        foreach ($class->attrGroups as $group) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Attributes: outer iterates groups, inner checks @phpstan-ignore efqs.loopsShouldNotBeNested (Attributes: outer iterates groups, inner checks)
            foreach ($group->attrs as $attribute) {
                if ($scope->resolveName($attribute->name) === Attribute::class) {
                    return true;
                }
            }
        }

        return false;
    }
}
