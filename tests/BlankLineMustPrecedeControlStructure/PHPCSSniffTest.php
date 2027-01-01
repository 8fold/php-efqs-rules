<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\BlankLineMustPrecedeControlStructure;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure\Message;
use Eightfold\EfqsRules\Tests\BlankLineMustPrecedeControlStructure\Diagnostics;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.ControlStructures.BlankLineMustPrecedeControlStructure';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_spacing_has_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function a_file_level_first_control_structure_has_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/GlobalCompliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function missing_blank_lines_are_reported(): void
    {
        $file = self::process(__DIR__ . '/Noncompliant.php');

        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            $expected[] = [
                'line' => $diagnostic->line,
                'column' => $diagnostic->column,
                'message' => Message::combined($diagnostic),
                'code' => self::CODE,
            ];
        }

        parent::assertSame($expected, self::errors($file));
    }

    #[Test]
    #[Group('phpcs')]
    public function phpcs_ignore_annotations_count_as_attached_comments(): void
    {
        $file = self::process(__DIR__ . '/PhpcsAnnotationNoncompliant.php');
        $diagnostic = new stdClass();
        $diagnostic->line = 9;
        $diagnostic->column = 5;
        $diagnostic->structure = 'foreach';

        parent::assertSame([[
            'line' => 9,
            'column' => 5,
            'message' => Message::combined($diagnostic),
            'code' => self::CODE,
        ]], self::errors($file));
    }

    /** @return list<array{line: int, column: int, message: mixed, code: mixed}> */
    private static function errors(File $file): array
    {
        $errors = [];
        foreach ($file->getErrors() as $line => $columns) {
            if (is_array($columns) === false) {
                continue;
            }
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Traversing PHPCS's line-to-column matrix. @phpstan-ignore efqs.loopsShouldNotBeNested
            foreach ($columns as $column => $reports) {
                if (is_array($reports) === false) {
                    continue;
                }
                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Traversing PHPCS's reports per column. @phpstan-ignore efqs.loopsShouldNotBeNested
                foreach ($reports as $report) {
                    if (is_array($report) === false) {
                        continue;
                    }
                    $errors[] = [
                        'line' => $line,
                        'column' => $column,
                        'message' => $report['message'] ?? null,
                        'code' => $report['source'] ?? null,
                    ];
                }
            }
        }

        return $errors;
    }

    private static function process(string $path): LocalFile
    {
        [$ruleset, $config] = self::configuration();
        $file = new LocalFile($path, $ruleset, $config);
        $file->process();

        return $file;
    }

    /** @return array{Ruleset, Config} */
    private static function configuration(): array
    {
        require_once dirname(__DIR__, 4) . '/vendor/squizlabs/php_codesniffer/autoload.php';

        if (defined('PHP_CODESNIFFER_CBF') === false) {
            define('PHP_CODESNIFFER_CBF', false);
        }
        if (defined('PHP_CODESNIFFER_VERBOSITY') === false) {
            define('PHP_CODESNIFFER_VERBOSITY', 0);
        }

        class_exists(Tokens::class);

        $standard = dirname(__DIR__, 2) . '/phpcs/EfqsPHPCS/ruleset.xml';
        $config = new Config(['--standard=' . $standard, '--sniffs=' . self::SNIFF, '--severity=1']);
        $config->cache = false;

        return [new Ruleset($config), $config];
    }
}
