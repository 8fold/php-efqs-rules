<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallablesMustDeclareValidType\Message;
use Eightfold\EfqsRules\CallablesMustDeclareValidType\PHPStanRule;
use Eightfold\EfqsRules\Tests\CallablesMustDeclareValidType\Diagnostics;
use LogicException;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPStanRuleTest extends RuleTestCase
{
    private const string IDENTIFIER = 'efqs.callablesMustDeclareValidType';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule(self::createReflectionProvider());
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_callables_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_verified_constraint_contradiction_is_reported(): void
    {
        $expected = [];
        foreach (Diagnostics::all() as $diagnostic) {
            if (property_exists($diagnostic, 'line') === false || is_int($diagnostic->line) === false) {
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
    public function structural_contradictions_recommend_more_appropriate_types(): void
    {
        $diagnostics = Diagnostics::all();
        foreach ($diagnostics as $diagnostic) {
            if (
                property_exists($diagnostic, 'recommendation') === false
                || is_string($diagnostic->recommendation) === false
                || $diagnostic->recommendation === ''
            ) {
                continue;
            }

            parent::assertStringEndsWith($diagnostic->recommendation, Message::help($diagnostic));
        }
    }

    #[Test]
    #[Group('phpstan')]
    public function diagnostics_cannot_be_ignored(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(count(Diagnostics::all()), $errors);
        foreach ($errors as $error) {
            parent::assertFalse($error->canBeIgnored());
            parent::assertSame(self::IDENTIFIER, $error->getIdentifier());
        }
    }

    #[Test]
    #[Group('phpstan')]
    public function test_files_are_out_of_scope(): void
    {
        parent::analyse([__FILE__], []);
    }
}
