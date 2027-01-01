<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\BlankLineMustFollowControlStructure;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\BlankLineMustFollowControlStructure\Message;
use Eightfold\EfqsRules\BlankLineMustFollowControlStructure\PHPStanRule;
use Eightfold\EfqsRules\Tests\BlankLineMustFollowControlStructure\Diagnostics;
use LogicException;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use stdClass;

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
    #[DataProvider('compliantFixtures')]
    public function compliant_examples_produce_no_reports(string $path): void
    {
        $this->analyse([$path], []);
    }

    /** @return iterable<string, array{string}> */
    public static function compliantFixtures(): iterable
    {
        yield 'block and end-of-file boundaries' => [__DIR__ . '/Compliant.php'];
        yield 'top-level structure at end-of-file' => [__DIR__ . '/GlobalCompliant.php'];
    }

    #[Test]
    #[Group('phpstan')]
    public function every_missing_separator_has_the_expected_line_and_message(): void
    {
        $expected = array_map(
            static function (stdClass $diagnostic): array {
                if (property_exists($diagnostic, 'line') === false || is_int($diagnostic->line) === false) {
                    throw new LogicException('A Follow diagnostic requires an integer line.');
                }

                return [Message::main($diagnostic), $diagnostic->line, Message::help($diagnostic)];
            },
            Diagnostics::noncompliant(),
        );

        $this->analyse([__DIR__ . '/Noncompliant.php'], $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function follow_identifier_is_non_ignorable(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']);

        self::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            self::assertSame('efqs.blankLineMustFollowControlStructure', $error->getIdentifier());
            self::assertFalse($error->canBeIgnored());
        }
    }
}
