<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

use Eightfold\EfqsRules\ConcreteClassesMustBeFinal\PHPStanRule as MustRule;
use Eightfold\EfqsRules\ClassesShouldBeFinal\PHPStanRule;
use PHPStan\DependencyInjection\Container;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPStanOverlapTest extends RuleTestCase
{
    protected function getRule(): PHPStanRule
    {
        $container = self::createStub(Container::class);
        $container->method('getServicesByTag')->willReturn([new MustRule()]);

        return new PHPStanRule($container);
    }

    #[Test]
    #[Group('phpstan')]
    public function should_variant_is_silent_when_must_variant_is_active(): void
    {
        parent::analyse([__DIR__ . '/Noncompliant.php'], []);
    }
}
