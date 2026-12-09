<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

use Eightfold\EfqsRules\ConcreteClassesMustBeFinal\PHPStanRule;
use Eightfold\EfqsRules\ClassesShouldBeFinal\PHPStanRule as ShouldRule;
use PHPStan\DependencyInjection\Container;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPStanMustOverlapTest extends RuleTestCase
{
    protected function getRule(): PHPStanRule
    {
        $container = self::createStub(Container::class);
        $container->method('getServicesByTag')->willReturn([new ShouldRule()]);

        return new PHPStanRule($container);
    }

    #[Test]
    #[Group('phpstan')]
    public function must_variant_keeps_error_when_should_variant_is_active(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(1, $errors);
        parent::assertStringContainsString('Only one', (string) $errors[0]->getTip());
        parent::assertFalse($errors[0]->canBeIgnored());
    }
}
