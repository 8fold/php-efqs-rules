<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CompositeOperandsMustBeInParentheses;

use Eightfold\EfqsRules\CompositeOperandsMustBeInParentheses\Message;
use Eightfold\EfqsRules\CompositeOperandsMustBeInParentheses\PHPStanRule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
final class PHPStanRuleTest extends RuleTestCase
{
    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_grouping_has_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_ungrouped_composite_operand_is_reported_where_it_begins(): void
    {
        $expected = [];
        foreach (Diagnostics::noncompliant() as [$line, $operand, $operator]) {
            $expected[] = [Message::operandMustBeInParentheses($operand, $operator), $line];
        }

        parent::analyse([__DIR__ . '/Noncompliant.php'], $expected);
    }
}
