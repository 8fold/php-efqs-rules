<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryOperatorsMustNotBeInConditionals;

use Eightfold\EfqsRules\Tests\TernaryOperatorsMustNotBeInConditionals\Diagnostics;


use Eightfold\EfqsRules\TernaryOperatorsMustNotBeInConditionals\Message;
use Eightfold\EfqsRules\TernaryOperatorsMustNotBeInConditionals\PHPStanRule;
use LogicException;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPStanRuleTest extends RuleTestCase
{
    private const string IDENTIFIER = 'efqs.ternaryOperatorsMustNotBeInConditionals';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_ternaries_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_ternary_in_a_conditional_is_reported_on_its_operator_line(): void
    {
        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
            ) {
                throw new LogicException('Diagnostics entries must carry an integer line.');
            }

            $expected[] = [
                Message::main($diagnostic),
                $diagnostic->line,
                Message::help($diagnostic),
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
