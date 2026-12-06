<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsRules\ClassesShouldBeStandalone\Message;
use Eightfold\EfqsRules\ClassesShouldBeStandalone\PHPStanRule;
use LogicException;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
final class PHPStanRuleTest extends RuleTestCase
{
    private const string IDENTIFIER = 'efqs.classesShouldBeStandalone';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_classes_have_no_diagnostics(): void
    {
        parent::analyse(
            [
                __DIR__ . '/Compliant.php',
                __DIR__ . '/AttributeCompliant.php',
                __DIR__ . '/RationaleCompliant.php',
                __DIR__ . '/ParentClass.php',
                __DIR__ . '/SubclassRationaleCompliant.php',
                __DIR__ . '/AbstractOutsideScope.php',
                __DIR__ . '/AttributeDefinitionOutsideScope.php',
            ],
            [],
        );
    }

    #[Test]
    #[Group('phpstan')]
    public function each_named_non_final_class_without_rationale_is_reported_as_ignorable(): void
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

        parent::analyse(
            [
                __DIR__ . '/Noncompliant.php',
                __DIR__ . '/ExtendingNoncompliant.php',
            ],
            $expected,
        );
    }

    #[Test]
    #[Group('phpstan')]
    public function each_diagnostic_uses_the_convention_identifier(): void
    {
        $identifiers = [];
        foreach (
            $this->gatherAnalyserErrors(
                [
                    __DIR__ . '/Noncompliant.php',
                    __DIR__ . '/ExtendingNoncompliant.php',
                ]
            ) as $error
        ) {
            $identifiers[] = $error->getIdentifier();
            parent::assertTrue($error->canBeIgnored());
        }

        parent::assertSame(
            array_fill(0, count(Diagnostics::noncompliant()), self::IDENTIFIER),
            $identifiers
        );
    }
}
