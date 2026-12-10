<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale\Diagnostics;


use Eightfold\EfqsRules\AbstractClassesMustDeclareRationale\Message;
use Eightfold\EfqsRules\AbstractClassesMustDeclareRationale\PHPStanRule;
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
    private const string IDENTIFIER = 'efqs.abstractClassesMustDeclareRationale';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_abstract_classes_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
        parent::analyse([__DIR__ . '/AttributeCompliant.php'], []);
        parent::analyse([__DIR__ . '/ReadonlyCompliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function imported_aliased_and_fully_qualified_attribute_classes_are_compliant(): void
    {
        $sources = [
            'use Attribute; #[Attribute] abstract class User {}',
            'use Attribute as Marker; #[Marker] abstract class User {}',
            '#[\\Attribute] abstract class User {}',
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
    public function each_unrationalized_abstract_class_is_reported(): void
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
    public function readonly_abstract_classes_without_rationale_are_reported(): void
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
    public function concrete_classes_with_abstract_rationale_are_reported(): void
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
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            parent::assertFalse($error->canBeIgnored());
            parent::assertSame(self::IDENTIFIER, $error->getIdentifier());
        }
    }
}
