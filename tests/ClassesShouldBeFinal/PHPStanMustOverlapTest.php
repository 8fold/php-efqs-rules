<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

use Eightfold\EfqsRules\ClassesMustBeFinal\PHPStanRule;
use PHPStan\Rules\Registry;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
final class PHPStanMustOverlapTest extends RuleTestCase
{
    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule(new class implements Registry
        {
            public function getRules(string $nodeType): array
            {
                return [new PHPStanRule()];
            }
        });
    }

    #[Test]
    #[Group('phpstan')]
    public function must_variant_keeps_error_when_should_variant_is_active(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(1, $errors);
        parent::assertStringContainsString('only one', $errors[0]->getMessage());
        parent::assertFalse($errors[0]->canBeIgnored());
    }
}
