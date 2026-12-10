<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal;

use Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal\Diagnostics;


use Eightfold\EfqsRules\ConcreteClassesMustBeFinal\Message;
use Eightfold\EfqsRules\ConcreteClassesMustBeFinal\PHPStanRule;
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
    private const string IDENTIFIER = 'efqs.concreteClassesMustBeFinal';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_classes_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
        parent::analyse([__DIR__ . '/AttributeCompliant.php'], []);
        parent::analyse([__DIR__ . '/AbstractCompliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function imported_aliased_and_fully_qualified_attribute_classes_are_compliant(): void
    {
        $sources = [
            'use Attribute; #[Attribute] class User {}',
            'use Attribute as Marker; #[Marker] class User {}',
            '#[\\Attribute] class User {}',
        ];
        foreach ($sources as $source) {
            $path = tempnam(sys_get_temp_dir(), 'efqs-attribute-');
            if ($path === false || file_put_contents($path, "<?php\n{$source}\n") === false) {
                throw new LogicException('Could not create an attribute fixture.');
            }

            try {
                parent::analyse([$path], []);
            } finally {
                unlink($path);
            }
        }
    }

    #[Test]
    #[Group('phpstan')]
    public function each_named_non_final_class_without_extends_is_reported(): void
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
    public function non_final_extending_classes_are_reported(): void
    {
        $errors = $this->gatherAnalyserErrors(
            [__DIR__ . '/AbstractCompliant.php', __DIR__ . '/ExtendsNoncompliant.php'],
        );

        parent::assertCount(1, $errors);
        parent::assertSame(Message::main(Diagnostics::extendingNoncompliant()[0]), $errors[0]->getMessage());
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
