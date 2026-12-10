<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use Eightfold\EfqsRules\Tests\FilesMustImportClassNames\Diagnostics;

use Eightfold\EfqsRules\FilesMustImportClassNames\Message;
use Eightfold\EfqsRules\FilesMustImportClassNames\PHPStanRule;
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
    private const string IDENTIFIER = 'efqs.filesMustImportClassNames';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule(self::createReflectionProvider());
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_imports_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_fully_qualified_reference_is_reported_where_it_begins(): void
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

        parent::analyse(self::noncompliantFiles(), $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_diagnostic_uses_the_convention_identifier(): void
    {
        $identifiers = [];
        foreach ($this->gatherAnalyserErrors(self::noncompliantFiles()) as $error) {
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
        $errors = $this->gatherAnalyserErrors(self::noncompliantFiles());

        parent::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            parent::assertFalse($error->canBeIgnored());
        }
    }

    /** @return list<string> */
    private static function noncompliantFiles(): array
    {
        return [
            __DIR__ . '/../OverriddenMethodsMustDeclareOverride/Contract.php',
            __DIR__ . '/../OverriddenMethodsMustDeclareOverride/Trait.php',
            __DIR__ . '/../OverriddenMethodsMustDeclareOverride/Widget.php',
            __DIR__ . '/../OverriddenMethodsMustDeclareOverride/ConcreteParent.php',
            __DIR__ . '/../OverriddenMethodsMustDeclareOverride/Compliant.php',
            __DIR__ . '/Noncompliant.php',
        ];
    }
}
