<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeFinal;

use Eightfold\EfqsRules\ClassesMustBeFinal\Message;
use Eightfold\EfqsRules\ClassesMustBeFinal\PHPStanRule;
use LogicException;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
final class PHPStanRuleTest extends RuleTestCase
{
    private const string IDENTIFIER = 'efqs.classesMustBeFinal';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_classes_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
        parent::analyse([__DIR__ . '/AbstractCompliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_named_non_final_class_is_reported(): void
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
    public function readonly_named_non_final_classes_are_reported(): void
    {
        $expected = [];
        foreach (Diagnostics::readonlyNoncompliant() as $diagnostic) {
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

        parent::analyse([__DIR__ . '/ReadonlyNoncompliant.php'], $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_diagnostic_uses_the_convention_identifier(): void
    {
        $identifiers = [];
        foreach ($this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']) as $error) {
            $identifiers[] = $error->getIdentifier();
        }
        foreach ($this->gatherAnalyserErrors([__DIR__ . '/ReadonlyNoncompliant.php']) as $error) {
            $identifiers[] = $error->getIdentifier();
        }

        parent::assertSame(
            array_fill(
                0,
                count(Diagnostics::noncompliant()) + count(Diagnostics::readonlyNoncompliant()),
                self::IDENTIFIER
            ),
            $identifiers
        );
    }

    #[Test]
    #[Group('phpstan')]
    public function diagnostics_cannot_be_ignored(): void
    {
        $errors = [
            ...$this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']),
            ...$this->gatherAnalyserErrors([__DIR__ . '/ReadonlyNoncompliant.php']),
        ];

        parent::assertCount(
            count(Diagnostics::noncompliant()) + count(Diagnostics::readonlyNoncompliant()),
            $errors
        );
        foreach ($errors as $error) {
            parent::assertFalse($error->canBeIgnored());
        }
    }
}
