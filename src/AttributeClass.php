<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules;

use Attribute;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;

final class AttributeClass
{
    public static function isDecorated(Class_ $class, Scope $scope): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($scope->resolveName($attribute->name) === Attribute::class) {
                    return true;
                }
            }
        }

        return false;
    }
}
