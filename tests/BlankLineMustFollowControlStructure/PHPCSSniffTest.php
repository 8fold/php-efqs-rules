<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\BlankLineMustFollowControlStructure;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\BlankLineMustFollowControlStructure\Message;
use Eightfold\EfqsRules\Tests\BlankLineMustFollowControlStructure\Diagnostics;
use LogicException;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string RULE = 'EfqsPHPCS.ControlStructures.BlankLineMustFollowControlStructure';

    private Config $config;

    private Ruleset $ruleset;

    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 4) . '/vendor/squizlabs/php_codesniffer/autoload.php';
        if (defined('PHP_CODESNIFFER_CBF') === false) {
            define('PHP_CODESNIFFER_CBF', false);
        }

        if (defined('PHP_CODESNIFFER_VERBOSITY') === false) {
            define('PHP_CODESNIFFER_VERBOSITY', 0);
        }

        class_exists(Tokens::class);

        $standard = dirname(__DIR__, 2) . '/phpcs/EfqsPHPCS/ruleset.xml';
        $this->config = new Config(['--standard=' . $standard, '--sniffs=' . self::RULE, '--severity=1']);
        $this->config->cache = false;
        $this->ruleset = new Ruleset($this->config);
    }

    #[Test]
    #[Group('phpcs')]
    #[DataProvider('compliantFixtures')]
    public function compliant_examples_produce_no_reports(string $path): void
    {
        $file = $this->inspect($path);

        self::assertSame([], $file->getErrors());
        self::assertSame([], $file->getWarnings());
    }

    /** @return iterable<string, array{string}> */
    public static function compliantFixtures(): iterable
    {
        yield 'block and end-of-file boundaries' => [__DIR__ . '/Compliant.php'];
        yield 'top-level structure at end-of-file' => [__DIR__ . '/GlobalCompliant.php'];
    }

    #[Test]
    #[Group('phpcs')]
    #[DataProvider('expectedDiagnostics')]
    public function each_missing_separator_has_its_exact_report(
        int $line,
        int $column,
        string $message,
        string $code,
    ): void {
        $errors = $this->inspect(__DIR__ . '/Noncompliant.php')->getErrors();
        self::assertArrayHasKey($line, $errors);
        $columns = $errors[$line] ?? null;
        self::assertIsArray($columns);
        $reports = $columns[$column] ?? null;
        self::assertIsArray($reports);
        $report = $reports[0] ?? null;
        self::assertIsArray($report);
        self::assertSame($message, $report['message'] ?? null);
        self::assertSame($code, $report['source'] ?? null);
    }

    /** @return iterable<string, array{int, int, string, string}> */
    public static function expectedDiagnostics(): iterable
    {
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            $line = $diagnostic->line ?? null;
            $column = $diagnostic->column ?? null;
            $structure = $diagnostic->structure ?? null;
            if (
                (is_int($line) === false)
                || (is_int($column) === false)
                || (is_string($structure) === false)
            ) {
                throw new LogicException('Follow diagnostics require line, column, and structure values.');
            }

            yield $structure . ' at line ' . $line => [
                $line,
                $column,
                Message::combined($diagnostic),
                self::RULE . '.Diagnostic',
            ];
        }
    }

    #[Test]
    #[Group('phpcs')]
    public function no_unexpected_reports_appear(): void
    {
        $file = $this->inspect(__DIR__ . '/Noncompliant.php');

        self::assertSame(count(Diagnostics::noncompliant()), $file->getErrorCount());
    }

    private function inspect(string $path): LocalFile
    {
        $file = new LocalFile($path, $this->ruleset, $this->config);
        $file->process();

        return $file;
    }
}
