<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsRules\Tests\LogicalOperandsMustBeInParentheses\Diagnostics;

use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Message;
use LogicException;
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
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.Operators.LogicalOperandsMustBeInParentheses';

    private const string CODE = self::SNIFF . '.Diagnostic';

    /**
     * Each expected triple quotes the operand with whitespace collapsed, then
     * names the operand's operator and the operator it is an operand of.
     *
     * @param list<array{string, string, string}> $expected
     */
    #[Test]
    #[Group('phpcs')]
    #[DataProvider('expressions')]
    public function detection_preserves_expression_boundaries_and_literal_content(
        string $expression,
        array $expected,
    ): void {
        $messages = [];
        foreach ($expected as [$operand, $operator, $enclosing]) {
            $diagnostic = new stdClass();
            $diagnostic->operand = $operand;
            $diagnostic->operator = $operator;
            $diagnostic->enclosing = $enclosing;
            $messages[] = Message::combined($diagnostic);
        }

        [$ruleset, $config] = self::configuration();
        $file = new DummyFile('<?php ' . $expression . ';', $ruleset, $config);
        $file->process();

        parent::assertSame($messages, array_column(self::errors($file), 'message'));
    }

    /** @return array<string, array{string, list<array{string, string, string}>}> */
    public static function expressions(): array
    {
        return [
            'complete grouping with grouped leaves' => ['(($a) && ($b)) || $c', []],
            'leaf grouping is not composite grouping' => [
                '($a) && ($b) || $c',
                [['($a) && ($b)', '&&', '||']],
            ],
            'whole expression is not operand grouping' => [
                '($a && $b || $c)',
                [['$a && $b', '&&', '||']],
            ],
            'reversed operands' => ['$a || $b && $c', [['$b && $c', '&&', '||']]],
            'independent arguments' => ['verify($a && $b, $c || $d)', []],
            'independent array elements' => ['[$a && $b, $c || $d]', []],
            'conditional delimiters are not operand grouping' => [
                'if ($a && $b || $c) {}',
                [['$a && $b', '&&', '||']],
            ],
            'operator text is not code' => ['"&& ||"', []],
            'literal whitespace is preserved' => [
                '"a  b" === $value && $ready || $admin',
                [['"a  b" === $value && $ready', '&&', '||']],
            ],
            'literal parentheses do not affect grouping' => [
                '"{$value}(" && $ready || $admin',
                [['"{$value}(" && $ready', '&&', '||']],
            ],
            'comments are normalized as whitespace' => [
                '$a && /* rationale */ $b || $c',
                [['$a && $b', '&&', '||']],
            ],
            'grouping comments do not hide parentheses' => [
                '( /* rationale */ $a && $b /* rationale */ ) || $c',
                [],
            ],
            'same conjunction family' => ['$a && $b and $c', []],
            'same disjunction family' => ['$a || $b or $c', []],
            'mixed operator spellings' => ['$a && $b or $c', [['$a && $b', '&&', 'or']]],
            'comparison operand' => ['$age >= 18 && $ready', []],
            'instanceof operand' => [
                '$subject instanceof \stdClass && $ready',
                [['$subject instanceof \stdClass', 'instanceof', '&&']],
            ],
            'grouped instanceof operand' => ['($subject instanceof \stdClass) && $ready', []],
            'negated grouped expression' => ['!($a && $b) || $c', []],
        ];
    }

    #[Test]
    #[Group('phpcs')]
    public function multiline_diagnostics_locate_the_start_of_the_operand(): void
    {
        $diagnostic = new stdClass();
        $diagnostic->operand = '$a && $b';
        $diagnostic->operator = '&&';
        $diagnostic->enclosing = '||';

        [$ruleset, $config] = self::configuration();
        $file = new DummyFile("<?php\n\t\$a\n\t&& \$b\n\t|| \$c;", $ruleset, $config);
        $file->process();

        parent::assertSame([[
            'line' => 2,
            'column' => 2,
            'message' => Message::combined($diagnostic),
            'code' => self::CODE,
        ]], self::errors($file));
    }

    #[Test]
    #[Group('phpcs')]
    public function invalid_php_is_not_reported_as_compliant(): void
    {
        [$ruleset, $config] = self::configuration();
        $file = new DummyFile('<?php $a && || $b;', $ruleset, $config);

        $this->expectException(LogicException::class);

        $file->process();
    }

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

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating line→column error matrix. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating line→column error matrix.)
            foreach ($columns as $column => $reports) {
                if (is_array($reports) === false) {
                    continue;
                }

                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating reports per column. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating reports per column.)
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
