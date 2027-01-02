<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Method;
use Eightfold\EfqsContracts\Callables\Query;
use ReflectionClass;

final class MagicMethodName
{
    /** @param ReflectionClass<object> $attribute */
    #[Query]
    public static function expectedFor(ReflectionClass $attribute): ?string
    {
        $shortName = $attribute->getShortName();
        if (
            str_starts_with($shortName, 'Magic') === false
            || $attribute->isSubclassOf(Method::class) === false
        ) {
            return null;
        }

        $suffix = substr($shortName, strlen('Magic'));
        if ($suffix === '') {
            return null;
        }

        return '__' . lcfirst($suffix);
    }
}
