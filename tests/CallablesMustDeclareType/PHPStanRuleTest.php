<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsRules\Tests\CallablesMustDeclareType\Diagnostics;

use Eightfold\EfqsRules\CallablesMustDeclareType\Message;
use Eightfold\EfqsRules\CallablesMustDeclareType\PHPStanRule;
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
    private const string IDENTIFIER = 'efqs.callablesMustDeclareType';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule(self::createReflectionProvider());
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_callables_have_no_diagnostics(): void
    {
        parent::analyse([
            __DIR__ . '/Compliant.php',
            __DIR__ . '/AliasCompliant.php',
            __DIR__ . '/CompliantBase.php',
            __DIR__ . '/CompliantContract.php',
            __DIR__ . '/CompliantChild.php',
            __DIR__ . '/ConsumerMethodMarker.php',
            __DIR__ . '/ParentPredicate.php',
        ], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_undeclared_callable_is_reported(): void
    {
        /** @var list<array{0: string, 1: int, 2: string}> $expected */
        $expected = [];
        foreach (Diagnostics::all() as $diagnostic) {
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

        parent::analyse($this->noncompliantFiles(), $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function diagnostics_cannot_be_ignored(): void
    {
        $errors = $this->gatherAnalyserErrors($this->noncompliantFiles());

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

    /** @return list<string> */
    private function noncompliantFiles(): array
    {
        return [
            __DIR__ . '/ParentPredicate.php',
            __DIR__ . '/Noncompliant.php',
            __DIR__ . '/InterfaceNoncompliant.php',
            __DIR__ . '/AbstractNoncompliant.php',
            __DIR__ . '/OverrideNoncompliant.php',
            __DIR__ . '/MethodNoncompliant.php',
            __DIR__ . '/AnonymousNoncompliant.php',
        ];
    }
}
