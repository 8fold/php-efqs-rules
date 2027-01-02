<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsContracts\Callables\Predicate;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\ReturnBool;
use Eightfold\EfqsContracts\Rfc2119;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PHPStan\Analyser\Scope;
use PHPUnit\Framework\TestCase;

#[AbstractRationale('Shares callable construction and scope resolution across direct voter contract tests.')]
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
abstract class VoterTestCase extends TestCase
{
    #[Query]
    protected function scope(): Scope
    {
        $scope = self::createStub(Scope::class);
        $scope->method('resolveName')
            ->willReturnCallback(static fn (Name $name): string => $name->toString());

        return $scope;
    }

    #[Factory]
    protected function constraint(
        string $name = ReturnBool::class,
        string $attributeClass = Predicate::class,
        Rfc2119 $level = Rfc2119::MUST,
        ?string $expectedMethod = null,
    ): ReflectedConstraint {
        return new ReflectedConstraint($name, $attributeClass, $level, $expectedMethod);
    }

    /** @param array<AttributeGroup> $attributes */
    #[Factory]
    protected function standalone(?string $returnType = null, array $attributes = []): Function_
    {
        return new Function_('probe', [
            'returnType' => ($returnType === null) ? null : new Identifier($returnType),
            'stmts' => [],
            'attrGroups' => $attributes,
        ]);
    }

    /**
     * @param null|array<\PhpParser\Node\Stmt> $statements
     * @param array<AttributeGroup> $attributes
     */
    #[Factory]
    protected function method(
        string $name,
        ?string $returnType = null,
        ?array $statements = null,
        array $attributes = [],
    ): ClassMethod {
        return new ClassMethod($name, [
            'returnType' => ($returnType === null) ? null : new Identifier($returnType),
            'stmts' => $statements,
            'attrGroups' => $attributes,
        ]);
    }
}
