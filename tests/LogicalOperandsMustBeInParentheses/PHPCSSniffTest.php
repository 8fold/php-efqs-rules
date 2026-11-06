<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Message;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\DummyFile;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.Operators.LogicalOperandsMustBeInParentheses';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_grouping_has_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    #[DataProvider('sourceCases')]
    public function file_level_detection_reports_once(string $source, int $expected): void
    {
        [$ruleset, $config] = self::configuration();
        $file = new DummyFile($source, $ruleset, $config);
        $file->process();

        parent::assertSame($expected, $file->getErrorCount());
        parent::assertSame([], $file->getWarnings());
    }

    /** @return array<string, array{string, int}> */
    public static function sourceCases(): array
    {
        return [
            'multiple PHP blocks do not repeat diagnostics' => [
                '<?php $a && $b || $c; ?>text<?php $d && $e || $f;',
                2,
            ],
            'short echo tags are analyzed' => ['<?= $a && $b || $c ?>', 1],
        ];
    }

    /**
     * PHPCS limitation: a sniff cannot refuse suppression, so MUST enforcement
     * depends on the run disabling annotations.
     */
    #[Test]
    #[Group('phpcs')]
    #[DataProvider('suppressionCases')]
    public function suppressions_apply_only_while_annotations_are_enabled(
        string $source,
        bool $annotations,
        int $expected,
    ): void {
        [$ruleset, $config] = self::configuration();
        $config->annotations = $annotations;
        $file = new DummyFile($source, $ruleset, $config);
        $file->process();

        parent::assertSame($expected, $file->getErrorCount());
    }

    /** @return array<string, array{string, bool, int}> */
    public static function suppressionCases(): array
    {
        $disabled = '<?php // phpcs:disable ' . self::CODE . "\n" . '$a && $b || $c;';
        $ignored = '<?php // phpcs:ignore ' . self::CODE . "\n" . '$a && $b || $c;' . "\n" . '$d && $e || $f;';

        return [
            'disable annotation suppresses by default' => [$disabled, true, 0],
            'ignore annotation suppresses its line by default' => [$ignored, true, 1],
            'disabled annotations enforce the convention' => [$disabled, false, 1],
            'disabled annotations report every ignored line' => [$ignored, false, 2],
        ];
    }

    #[Test]
    #[Group('phpcs')]
    public function quoted_literal_content_survives_tab_expansion(): void
    {
        [$ruleset, $config] = self::configuration();
        $config->tabWidth = 4;
        $operand = '"a' . "\t" . 'b" === $value && $ready';
        $file = new DummyFile('<?php ' . $operand . ' || $admin;', $ruleset, $config);
        $file->process();
        $errors = self::errors($file);

        parent::assertCount(1, $errors);

        $diagnostic = new stdClass();
        $diagnostic->operand = $operand;
        $diagnostic->operator = '&&';
        $diagnostic->enclosing = '||';
        parent::assertSame(Message::combined($diagnostic), $errors[0]['message']);
    }

    #[Test]
    #[Group('phpcs')]
    public function each_ungrouped_composite_operand_is_reported_where_it_begins(): void
    {
        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            $expected[] = [
                'line' => $diagnostic->line,
                'column' => $diagnostic->column,
                'message' => Message::combined($diagnostic),
                'code' => self::CODE,
            ];
        }

        $file = self::process(__DIR__ . '/Noncompliant.php');

        parent::assertSame($expected, self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    /**
     * @return list<array{line: int, column: int, message: mixed, code: mixed}>
     */
    private static function errors(File $file): array
    {
        $errors = [];
        foreach ($file->getErrors() as $line => $columns) {
            if (is_array($columns) === false) {
                continue;
            }
            foreach ($columns as $column => $reports) {
                if (is_array($reports) === false) {
                    continue;
                }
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

        // Loading Tokens defines the PHPCS token constants the tokenizer needs.
        class_exists(Tokens::class);

        $standard = dirname(__DIR__, 2) . '/phpcs/EfqsPHPCS/ruleset.xml';
        $config = new Config(['--standard=' . $standard, '--sniffs=' . self::SNIFF, '--severity=1']);
        $config->cache = false;

        return [new Ruleset($config), $config];
    }
}
