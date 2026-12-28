<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\BlankLineMustPrecedeControlStructure;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure\Message;
use Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure\PHPStanRule;
use Eightfold\EfqsRules\Tests\BlankLineMustPrecedeControlStructure\Diagnostics;
use LogicException;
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
    public function compliant_spacing_has_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function a_file_level_first_control_structure_has_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/GlobalCompliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function missing_blank_lines_are_reported(): void
    {
        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            if (property_exists($diagnostic, 'line') === false || is_int($diagnostic->line) === false) {
                throw new LogicException('Diagnostics entries must carry an integer line.');
            }
            $expected[] = [Message::main($diagnostic), $diagnostic->line, Message::help($diagnostic)];
        }

        parent::analyse([__DIR__ . '/Noncompliant.php'], $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function diagnostics_use_the_non_ignorable_convention_identifier(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            parent::assertSame('efqs.blankLineMustPrecedeControlStructure', $error->getIdentifier());
            parent::assertFalse($error->canBeIgnored());
        }
    }
}
