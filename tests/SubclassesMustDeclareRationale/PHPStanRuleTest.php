<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale\Diagnostics;


use Eightfold\EfqsRules\SubclassesMustDeclareRationale\Message;
use Eightfold\EfqsRules\SubclassesMustDeclareRationale\PHPStanRule;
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
    private const string IDENTIFIER = 'efqs.subclassesMustDeclareRationale';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_named_and_anonymous_subclasses_have_no_diagnostics(): void
    {
        parent::analyse(
            [
                __DIR__ . '/Parent.php',
                __DIR__ . '/Compliant.php',
                __DIR__ . '/AliasCompliant.php',
                __DIR__ . '/FullyQualifiedCompliant.php',
                __DIR__ . '/AnonymousCompliant.php',
                __DIR__ . '/AbstractOutsideScope.php',
            ],
            [],
        );
    }

    #[Test]
    #[Group('phpstan')]
    public function each_unrationalized_subclass_is_reported(): void
    {
        /** @var list<array{0: string, 1: int, 2: string}> $expected */
        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
            ) {
                throw new LogicException('Diagnostics entries must carry an integer line.');
            }

            $line = $diagnostic->line;
            $expected[] = [
                Message::main($diagnostic),
                $line,
                Message::help($diagnostic),
            ];
        }

        parent::analyse([__DIR__ . '/Parent.php', __DIR__ . '/Noncompliant.php'], $expected);
        /** @var list<array{0: string, 1: int, 2: string}> $guestExpected */
        $guestExpected = [];
        foreach (Diagnostics::guestNoncompliant() as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
            ) {
                throw new LogicException('Diagnostics entries must carry an integer line.');
            }

            $guestExpected[] = [
                Message::main($diagnostic),
                $diagnostic->line,
                Message::help($diagnostic),
            ];
        }
        parent::analyse([__DIR__ . '/Parent.php', __DIR__ . '/GuestNoncompliant.php'], $guestExpected);
    }

    #[Test]
    #[Group('phpstan')]
    public function standalone_classes_with_subclass_rationale_are_reported(): void
    {
        $expected = [];
        foreach (Diagnostics::misuseNoncompliant() as $diagnostic) {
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

        parent::analyse([__DIR__ . '/MisuseNoncompliant.php'], $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function diagnostics_cannot_be_ignored(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Parent.php', __DIR__ . '/Noncompliant.php']);

        parent::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            parent::assertFalse($error->canBeIgnored());
            parent::assertSame(self::IDENTIFIER, $error->getIdentifier());
        }

        $guestErrors = $this->gatherAnalyserErrors([
            __DIR__ . '/Parent.php',
            __DIR__ . '/GuestNoncompliant.php',
        ]);
        parent::assertCount(count(Diagnostics::guestNoncompliant()), $guestErrors);
    }
}
