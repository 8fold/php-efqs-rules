<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNameStringsMustUseClassConstants;

use Eightfold\EfqsRules\Tests\ClassNameStringsMustUseClassConstants\Diagnostics;


use Eightfold\EfqsRules\ClassNameStringsMustUseClassConstants\Message;
use Eightfold\EfqsRules\ClassNameStringsMustUseClassConstants\PHPStanRule;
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
    private const string IDENTIFIER = 'efqs.classNameStringsMustUseClassConstants';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule(self::createReflectionProvider());
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_class_names_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_class_name_string_is_reported(): void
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
    public function each_diagnostic_uses_the_convention_identifier_and_is_non_ignorable(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            parent::assertSame(self::IDENTIFIER, $error->getIdentifier());
            parent::assertFalse($error->canBeIgnored());
        }
    }
}
