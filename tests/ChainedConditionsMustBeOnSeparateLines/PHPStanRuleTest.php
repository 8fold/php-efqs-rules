<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ChainedConditionsMustBeOnSeparateLines;

use Eightfold\EfqsRules\Tests\ChainedConditionsMustBeOnSeparateLines\Diagnostics;
use Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines\Message;
use Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines\PHPStanRule;
use Eightfold\EfqsContracts\SubclassRationale;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/** @extends RuleTestCase<PHPStanRule> */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPStanRuleTest extends RuleTestCase
{
    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_conditions_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function every_chained_condition_is_reported(): void
    {
        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            if (is_int($diagnostic->line) === false) {
                continue;
            }

            $expected[] = [
                Message::main($diagnostic),
                $diagnostic->line,
                Message::help($diagnostic),
            ];
        }

        parent::analyse([__DIR__ . '/Noncompliant.php'], $expected);
    }
}
