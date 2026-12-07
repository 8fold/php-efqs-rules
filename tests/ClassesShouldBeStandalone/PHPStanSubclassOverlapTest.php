<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\ClassesShouldBeStandalone\PHPStanRule;
use Eightfold\EfqsRules\SubclassesMustDeclareRationale\PHPStanRule as SubclassMustRule;
use PHPStan\DependencyInjection\Container;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPStanSubclassOverlapTest extends RuleTestCase
{
    protected function getRule(): PHPStanRule
    {
        $container = self::createStub(Container::class);
        $container->method('getServicesByTag')->willReturn(
            [new SubclassMustRule()]
        );

        return new PHPStanRule($container);
    }

    #[Test]
    #[Group('phpstan')]
    public function extending_classes_stay_silent_when_the_subclass_must_variant_is_active(): void
    {
        parent::analyse(
            [__DIR__ . '/ParentClass.php', __DIR__ . '/ExtendsNoncompliant.php'],
            [],
        );
    }

    #[Test]
    #[Group('phpstan')]
    public function standalone_classes_remain_this_conventions_subjects(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(1, $errors);
        parent::assertStringContainsString('`User`', $errors[0]->getMessage());
    }
}
