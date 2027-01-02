<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Method;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\StandaloneFunction;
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

    #[Query]
    public static function attributeFor(string $methodName): ?string
    {
        if (str_starts_with($methodName, '__') === false) {
            return null;
        }

        $suffix = substr($methodName, strlen('__'));
        if ($suffix === '') {
            return null;
        }

        $attributeClass = 'Eightfold\\EfqsContracts\\Callables\\Magic' . ucfirst($suffix);
        if (class_exists($attributeClass) === false) {
            return null;
        }

        $attribute = new ReflectionClass($attributeClass);
        $expectedMethod = self::expectedFor($attribute);
        if ($expectedMethod === null || strtolower($expectedMethod) !== strtolower($methodName)) {
            return null;
        }

        return $attribute->getShortName();
    }

    #[Query]
    public static function standaloneRecommendation(): string
    {
        $attribute = new ReflectionClass(StandaloneFunction::class);

        return 'Declare #[' . $attribute->getShortName() . '] instead; '
            . 'a standalone function cannot be a magic method.';
    }
}
