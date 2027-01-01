<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\BlankLineMustFollowControlStructure;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\BlankLineMustFollowControlStructure\Message;
use Eightfold\EfqsRules\Tests\BlankLineMustFollowControlStructure\Diagnostics;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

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
    public function every_missing_separator_has_an_exact_native_position(): void
    {
        $expected = array_map(
            static fn (stdClass $diagnostic): array => [
                'line' => $diagnostic->line,
                'column' => $diagnostic->column,
                'message' => Message::combined($diagnostic),
                'code' => self::RULE . '.Diagnostic',
            ],
            Diagnostics::noncompliant(),
        );

        self::assertSame($expected, $this->nativeErrors($this->inspect(__DIR__ . '/Noncompliant.php')));
    }

    private function inspect(string $path): LocalFile
    {
        $file = new LocalFile($path, $this->ruleset, $this->config);
        $file->process();

        return $file;
    }

    /** @return list<array{line: int, column: int, message: mixed, code: mixed}> */
    private function nativeErrors(File $file): array
    {
        $actual = [];
        foreach ($file->getErrors() as $line => $columns) {
            if (is_array($columns) === false) {
                continue;
            }
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Read PHPCS's line-to-column matrix. @phpstan-ignore efqs.loopsShouldNotBeNested
            foreach ($columns as $column => $reports) {
                if (is_array($reports) === false) {
                    continue;
                }
                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Read one column's reports. @phpstan-ignore efqs.loopsShouldNotBeNested
                foreach ($reports as $report) {
                    if (is_array($report) === false) {
                        continue;
                    }
                    $actual[] = [
                        'line' => $line,
                        'column' => $column,
                        'message' => $report['message'] ?? null,
                        'code' => $report['source'] ?? null,
                    ];
                }
            }
        }

        return $actual;
    }
}
