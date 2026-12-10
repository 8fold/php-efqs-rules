<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsShouldNotBeDeclaredInsideClosures;

use Eightfold\EfqsRules\Tests\LoopsShouldNotBeDeclaredInsideClosures\Diagnostics;


use Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures\Message;
use Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures\PHPStanRule;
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
    private const string IDENTIFIER = 'efqs.loopsShouldNotBeDeclaredInsideClosures';

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/phpstan-fixture.neon'];
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_callable_iteration_has_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_literal_loop_inside_a_closure_is_reported_once_at_its_keyword(): void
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
    public function each_diagnostic_uses_the_convention_identifier_and_is_ignorable(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        parent::assertSame(
            array_fill(0, count(Diagnostics::noncompliant()), self::IDENTIFIER),
            array_map(
                static fn ($error): ?string => $error->getIdentifier(),
                $errors,
            ),
        );

        foreach ($errors as $error) {
            parent::assertTrue($error->canBeIgnored());
        }
    }
}
