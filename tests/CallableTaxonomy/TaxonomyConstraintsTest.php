<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Attribute;
use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use Eightfold\EfqsRules\CallableTaxonomy\TaxonomyConstraints;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class TaxonomyConstraintsTest extends TestCase
{
    #[Test]
    public function every_taxonomy_attribute_is_a_native_attribute_with_unique_policies(): void
    {
        $classes = self::taxonomyClasses();
        self::assertNotEmpty($classes);

        $constraints = new TaxonomyConstraints();
        foreach ($classes as $class) {
            $reflection = new ReflectionClass($class);
            $nativeAttributes = array_filter(
                $reflection->getAttributes(),
                static fn ($attribute): bool => $attribute->getName() === Attribute::class,
            );
            self::assertNotEmpty($nativeAttributes, $class . ' must declare native Attribute.');

            $reflected = $constraints->forAttribute($class);
            $names = array_map(
                static fn (ReflectedConstraint $constraint): string => $constraint->name,
                $reflected,
            );
            self::assertSame($names, array_unique($names), $class . ' has duplicate reflected policies.');
        }
    }

    #[Test]
    public function every_reflected_constraint_retains_its_source_taxonomy(): void
    {
        $constraints = new TaxonomyConstraints();
        foreach (self::taxonomyClasses() as $class) {
            $sources = array_map(
                static fn (ReflectedConstraint $constraint): string => $constraint->attributeClass,
                $constraints->forAttribute($class),
            );
            self::assertSame(array_fill(0, count($sources), $class), $sources);
        }
    }

    /** @return list<class-string> */
    #[Factory]
    private static function taxonomyClasses(): array
    {
        $root = dirname(__DIR__, 3) . '/php-efqs-contracts/src/Callables';
        $paths = glob($root . '/*.php');
        if ($paths === false) {
            throw new RuntimeException('Unable to enumerate callable taxonomy attributes.');
        }

        $classes = array_map(self::taxonomyClass(...), $paths);
        sort($classes);

        return $classes;
    }

    /** @return class-string */
    #[Factory]
    private static function taxonomyClass(string $path): string
    {
        $class = 'Eightfold\\EfqsContracts\\Callables\\' . basename($path, '.php');
        if (class_exists($class) === false) {
            throw new RuntimeException('Taxonomy attribute class not found: ' . $class);
        }

        return $class;
    }
}
