<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

use Eightfold\EfqsRules\ClassesMustBeFinal\PHPStanRule as MustRule;
use Eightfold\EfqsRules\ClassesShouldBeFinal\PHPStanRule;
use PHPStan\Rules\Registry;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
final class PHPStanOverlapTest extends RuleTestCase
{
    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule(new class implements Registry
        {
            public function getRules(string $nodeType): array
            {
                return [new MustRule()];
            }
        });
    }

    #[Test]
    #[Group('phpstan')]
    public function should_variant_is_silent_when_must_variant_is_active(): void
    {
        parent::analyse([__DIR__ . '/Noncompliant.php'], []);
    }
}
