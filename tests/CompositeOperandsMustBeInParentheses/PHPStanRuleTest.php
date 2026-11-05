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
    private const string IDENTIFIER = 'efqs.logicalOperandNotInParentheses';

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
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            $expected[] = [
                Message::violation($diagnostic['operand']),
                $diagnostic['line'],
                Message::tip($diagnostic['operator'], $diagnostic['enclosing']),
            ];
        }

        parent::analyse([__DIR__ . '/Noncompliant.php'], $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_diagnostic_uses_the_convention_identifier(): void
    {
        $identifiers = [];
        foreach ($this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']) as $error) {
            $identifiers[] = $error->getIdentifier();
        }

        parent::assertSame(
            array_fill(0, count(Diagnostics::noncompliant()), self::IDENTIFIER),
            $identifiers
        );
    }

    #[Test]
    #[Group('phpstan')]
    public function diagnostics_cannot_be_ignored(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            parent::assertFalse($error->canBeIgnored());
        }
    }
}
