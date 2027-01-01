<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryConditionsMustBeInParentheses;

use Eightfold\EfqsRules\Tests\TernaryConditionsMustBeInParentheses\Diagnostics;

use Eightfold\EfqsRules\TernaryConditionsMustBeInParentheses\Message;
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
    private const string SNIFF = 'EfqsPHPCS.Operators.TernaryConditionsMustBeInParentheses';

    private const string CODE = self::SNIFF . '.Diagnostic';

    /**
     * @param list<string> $operators operator forms expected, in source order
     */
    #[Test]
    #[Group('phpcs')]
    #[DataProvider('expressions')]
    public function detection_requires_parentheses_around_each_condition(
        string $expression,
        array $operators,
    ): void {
        $messages = [];
        foreach ($operators as $operator) {
            $diagnostic = new stdClass();
            $diagnostic->operator = $operator;
            $messages[] = Message::combined($diagnostic);
        }

        [$ruleset, $config] = self::configuration();
        $file = new DummyFile('<?php ' . $expression . ';', $ruleset, $config);
        $file->process();

        parent::assertSame($messages, array_column(self::errors($file), 'message'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function expressions(): array
    {
        return [
            'grouped variable' => ['($a) ? $b : $c', []],
            'ungrouped variable' => ['$a ? $b : $c', ['?']],
            'grouped comparison' => ['($a >= 1) ? $b : $c', []],
            'ungrouped comparison' => ['$a >= 1 ? $b : $c', ['?']],
            'grouped shorthand' => ['($a) ?: $b', []],
            'ungrouped shorthand' => ['$a ?: $b', ['?:']],
            'whole ternary is not condition grouping' => ['($a ? $b : $c)', ['?']],
            'whole ternary plus condition grouping' => ['(($a) ? $b : $c)', []],
            'call arguments are not condition grouping' => ['f($a) ? $b : $c', ['?']],
            'grouped call' => ['(f($a)) ? $b : $c', []],
            'ungrouped logical condition' => ['$a && $b ? $c : $d', ['?']],
            'grouped logical condition' => ['($a && $b) ? $c : $d', []],
            'grouped instanceof' => ['($a instanceof B) ? $c : $d', []],
            'ungrouped instanceof' => ['$a instanceof B ? $c : $d', ['?']],
            'nested ternary groups independently' => ['($a) ? (($b) ? 1 : 2) : 3', []],
            'nested ternary with ungrouped inner condition' => ['($a) ? ($b ? 1 : 2) : 3', ['?']],
            'else branch ternary with ungrouped condition' => ['($a) ? 1 : ($b ? 2 : 3)', ['?']],
            'argument ternary' => ['f($a ? 1 : 2)', ['?']],
            'comments do not hide condition parentheses' => ['( /* why */ $a) ? $b : $c', []],
            'null coalescing is not a ternary' => ['$a ?? $b', []],
            'nullable types are not ternaries' => ['fn(?string $a): ?string => $a', []],
            'nullsafe is not a ternary' => ['$a?->b', []],
            'strings are not code' => ['"a ? b : c"', []],
            'array element ternaries are independent' => ['[($a) ? 1 : 2, $b ? 3 : 4]', ['?']],
        ];
    }

    #[Test]
    #[Group('phpcs')]
    public function compliant_grouping_has_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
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
        $disabled = '<?php // phpcs:disable ' . self::CODE . "\n" . '$a ? $b : $c;';

        return [
            'disable annotation suppresses by default' => [$disabled, true, 0],
            'disabled annotations enforce the convention' => [$disabled, false, 1],
        ];
    }

    #[Test]
    #[Group('phpcs')]
    public function each_ungrouped_condition_is_reported_at_its_question_mark(): void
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
