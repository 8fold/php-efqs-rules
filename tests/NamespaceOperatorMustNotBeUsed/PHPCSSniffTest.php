<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed;

use Eightfold\EfqsRules\Tests\NamespaceOperatorMustNotBeUsed\Diagnostics;
use Eightfold\EfqsRules\NamespaceOperatorMustNotBeUsed\Message;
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
    private const string SNIFF = 'EfqsPHPCS.Files.NamespaceOperatorMustNotBeUsed';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_imports_have_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function each_namespace_operator_is_reported_where_it_begins(): void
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
     * Only the namespace operator is flagged: declarations, imports, docblocks,
     * and string literals are exempt by token type.
     *
     * @param list<string> $expected operands in source order
     */
    #[Test]
    #[Group('phpcs')]
    #[DataProvider('contextCases')]
    public function contexts_match_ast_detection(string $source, array $expected): void
    {
        $messages = [];
        foreach ($expected as $operand) {
            $diagnostic = new stdClass();
            $diagnostic->operand = $operand;
            $messages[] = Message::combined($diagnostic);
        }

        [$ruleset, $config] = self::configuration();
        $file = new DummyFile('<?php ' . $source, $ruleset, $config);
        $file->process();

        parent::assertSame($messages, array_column(self::errors($file), 'message'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function contextCases(): array
    {
        return [
            'namespace declaration is exempt' => ['namespace A\\B; $x = 1;', []],
            'bracketed namespace declaration is exempt' => ['namespace A { $x = 1; }', []],
            'import use is exempt' => ['use A\\B; use function A\\f; use const A\\C;', []],
            'qualified names are exempt' => ['$x = new A\\B(); $y = new \\C\\D();', []],
            'docblock mention is exempt' => ['/** @var namespace\\B */ $x = null;', []],
            'string literal is exempt' => ['$s = "namespace\\B";', []],
            'relative class is flagged' => ['$x = new namespace\\B();', ['namespace\\B']],
            'relative function is flagged' => ['namespace\\f();', ['namespace\\f']],
            'relative constant is flagged' => ['$x = namespace\\C;', ['namespace\\C']],
            'relative extends is flagged' => ['class X extends namespace\\B {}', ['namespace\\B']],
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
        parent::assertSame([], $file->getWarnings());
    }

    /** @return array<string, array{string, bool, int}> */
    public static function suppressionCases(): array
    {
        $disabled = '<?php // phpcs:disable ' . self::CODE . "\n" . '$a = new namespace\DateTime();';
        $ignored = '<?php // phpcs:ignore ' . self::CODE . "\n"
            . '$a = new namespace\DateTime();' . "\n"
            . '$b = new namespace\DateTime();';

        return [
            'disable annotation suppresses by default' => [$disabled, true, 0],
            'ignore annotation suppresses its line by default' => [$ignored, true, 1],
            'disabled annotations enforce the convention' => [$disabled, false, 1],
            'disabled annotations report every ignored line' => [$ignored, false, 2],
        ];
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
